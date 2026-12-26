<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Services\TransactionAttachmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class TransactionAttachmentController extends Controller
{
    public function index(Transaction $transaction)
    {
        abort_unless(Schema::hasTable('transaction_attachments'), 503, 'Migration bukti transaksi belum diterapkan.');

        return view('attachments.index', ['transaction' => $transaction,
            'attachments' => $transaction->attachments()->latest('id')->get()]);
    }

    public function store(Request $request, Transaction $transaction, TransactionAttachmentService $service)
    {
        abort_unless(Schema::hasTable('transaction_attachments'), 503, 'Migration bukti transaksi belum diterapkan.');
        $data = $request->validate(['file' => ['required', 'file', 'max:5120', 'mimetypes:application/pdf,image/png,image/jpeg']]);
        try {
            $service->upload($transaction, $data['file'], $request->user()->id);

            return back()->with('status', 'Bukti transaksi tersimpan secara privat.');
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function download(Transaction $transaction, int $attachment, TransactionAttachmentService $service)
    {
        abort_unless(Schema::hasTable('transaction_attachments'), 503, 'Migration bukti transaksi belum diterapkan.');
        $attachment = TransactionAttachment::query()->findOrFail($attachment);
        abort_unless($attachment->transaction_id === $transaction->id, 404);
        try {
            $path = $service->downloadPath($attachment);
        } catch (RuntimeException) {
            abort(404);
        }

        return response()->download($path, $attachment->file_name, [
            'Content-Type' => 'application/octet-stream', 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
