<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class TransactionAttachmentService
{
    private const TYPES = ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg'];

    public function upload(Transaction $transaction, UploadedFile $file, int $actorId): TransactionAttachment
    {
        Validator::make(['file' => $file], [
            'file' => ['required', 'file', 'max:5120', 'mimetypes:application/pdf,image/png,image/jpeg'],
        ])->validate();
        $mime = $file->getMimeType();
        if (! isset(self::TYPES[$mime])) {
            throw new RuntimeException('Tipe bukti transaksi tidak didukung.');
        }
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, match ($mime) {
            'application/pdf' => ['pdf'], 'image/png' => ['png'], 'image/jpeg' => ['jpg', 'jpeg'],
        }, true)) {
            throw new RuntimeException('Ekstensi file bukti tidak sesuai dengan isinya.');
        }
        $name = trim(basename(str_replace('\\', '/', $file->getClientOriginalName())));
        $name = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'bukti', 0, 255);

        return app(AttachmentBackupLock::class)->run(
            fn () => $this->persist($transaction, $file, $actorId, $mime, $name),
        );
    }

    private function persist(Transaction $transaction, UploadedFile $file, int $actorId, string $mime, string $name): TransactionAttachment
    {
        $path = 'transaction-evidence/'.$transaction->id.'/'.Str::uuid().'.'.self::TYPES[$mime];
        $disk = Storage::disk('local');
        if (! $disk->putFileAs(dirname($path), $file, basename($path))) {
            $disk->delete($path);
            throw new RuntimeException('Bukti transaksi gagal disimpan.');
        }
        try {
            return DB::transaction(function () use ($transaction, $path, $name, $mime, $file, $actorId) {
                $attachment = TransactionAttachment::query()->create([
                    'transaction_id' => $transaction->id, 'file_name' => $name,
                    'file_path' => $path, 'mime_type' => $mime, 'file_size' => $file->getSize(),
                ]);
                DB::table('audit_logs')->insert([
                    'user_id' => $actorId, 'action' => 'attachment_uploaded',
                    'auditable_type' => TransactionAttachment::class, 'auditable_id' => $attachment->id,
                    'old_values' => null, 'new_values' => json_encode(['transaction_id' => $transaction->id, 'mime_type' => $mime, 'file_size' => $file->getSize()]),
                    'description' => 'Bukti transaksi ditambahkan pada penyimpanan privat.', 'created_at' => now(),
                ]);

                return $attachment;
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }
    }

    public function downloadPath(TransactionAttachment $attachment): string
    {
        if (! preg_match('#\Atransaction-evidence/[1-9][0-9]*/[a-f0-9-]{36}\.(?:pdf|png|jpg)\z#', $attachment->file_path)
            || (int) explode('/', $attachment->file_path)[1] !== $attachment->transaction_id) {
            throw new RuntimeException('Path bukti transaksi tidak valid.');
        }
        $disk = Storage::disk('local');
        $path = $disk->path($attachment->file_path);
        $real = realpath($path);
        $root = realpath($disk->path(''));
        if ($real === false || $root === false || is_link($path)
            || ! str_starts_with(strtolower(str_replace('\\', '/', $real)), strtolower(str_replace('\\', '/', $root)).'/')) {
            throw new RuntimeException('Bukti transaksi tidak ditemukan pada penyimpanan privat.');
        }

        return $real;
    }
}
