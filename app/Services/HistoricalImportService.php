<?php

namespace App\Services;

use App\Models\FundAccount;
use App\Models\LegacyReconciliation;
use App\Models\OpeningBalance;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class HistoricalImportService
{
    private const HEADERS = [
        'transactions' => ['source_id', 'type', 'transaction_at', 'category_code', 'account_id', 'payment_method_id', 'title', 'amount', 'description'],
        'differences' => ['report_date', 'difference', 'notes'],
    ];

    public function template(string $mode): string
    {
        $this->assertMode($mode);

        return implode(',', self::HEADERS[$mode])."\r\n";
    }

    public function preview(UploadedFile $file, string $mode, int $actorId): array
    {
        $this->assertMode($mode);
        if ($file->getSize() === false || $file->getSize() > 2097152 || strtolower($file->getClientOriginalExtension()) !== 'csv') {
            throw ValidationException::withMessages(['file' => 'Gunakan CSV UTF-8 maksimal 2 MB.']);
        }
        $bytes = file_get_contents($file->getRealPath());
        if (! is_string($bytes) || ! mb_check_encoding($bytes, 'UTF-8') || str_contains($bytes, "\0")) {
            throw ValidationException::withMessages(['file' => 'CSV harus teks UTF-8 yang valid.']);
        }
        $digest = hash('sha256', $bytes);
        $handle = fopen($file->getRealPath(), 'rb');
        try {
            $header = fgetcsv($handle);
            if ($header === false) {
                throw ValidationException::withMessages(['file' => 'CSV kosong.']);
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            if ($header !== self::HEADERS[$mode]) {
                throw ValidationException::withMessages(['file' => 'Kolom CSV tidak sesuai template '.($mode === 'transactions' ? 'transaksi' : 'selisih').'.']);
            }
            $rows = [];
            $errors = [];
            $seen = [];
            $line = 1;
            while (($cells = fgetcsv($handle)) !== false) {
                $line++;
                if ($cells === [null]) {
                    continue;
                }
                if ($line > 501) {
                    throw ValidationException::withMessages(['file' => 'Maksimal 500 baris data per impor.']);
                }
                if (count($cells) !== count($header)) {
                    $errors[] = "Baris $line: jumlah kolom tidak sesuai.";

                    continue;
                }
                $row = array_combine($header, array_map('trim', $cells));
                $key = $mode === 'transactions' ? $row['source_id'] : $row['report_date'];
                if (isset($seen[$key])) {
                    $errors[] = "Baris $line: identitas sumber/tanggal berulang dalam file.";

                    continue;
                }
                $seen[$key] = true;
                try {
                    $rows[] = $mode === 'transactions'
                        ? $this->transactionRow($row, $line, $actorId)
                        : $this->differenceRow($row, $line);
                } catch (RuntimeException $exception) {
                    $errors[] = "Baris $line: ".$exception->getMessage();
                }
            }
            if ($rows === [] && $errors === []) {
                $errors[] = 'CSV tidak memiliki baris data.';
            }

            return ['mode' => $mode, 'digest' => $digest, 'rows' => $rows,
                'errors' => $errors, 'new' => count(array_filter($rows, fn ($row) => $row['state'] === 'new')),
                'duplicate' => count(array_filter($rows, fn ($row) => $row['state'] === 'duplicate'))];
        } finally {
            fclose($handle);
        }
    }

    public function commit(array $preview, int $actorId): array
    {
        if ($preview['errors'] !== [] || $preview['rows'] === []) {
            throw ValidationException::withMessages(['file' => 'Pratinjau masih memiliki kesalahan atau kosong.']);
        }

        return DB::transaction(function () use ($preview, $actorId) {
            $inserted = 0;
            $skipped = 0;
            foreach ($preview['rows'] as $item) {
                if ($item['state'] === 'duplicate') {
                    $skipped++;

                    continue;
                }
                if ($preview['mode'] === 'differences') {
                    $row = $item['data'];
                    $existing = LegacyReconciliation::query()->where('report_date', $row['report_date'])->lockForUpdate()->first();
                    if ($existing) {
                        if ($existing->difference !== $row['difference'] || (string) $existing->notes !== $row['notes']) {
                            throw ValidationException::withMessages(['file' => 'Data selisih berubah sejak pratinjau.']);
                        }
                        $skipped++;

                        continue;
                    }
                    LegacyReconciliation::query()->create($row);
                } else {
                    $row = $item['data'];
                    $before = Transaction::query()->where('transaction_code', $item['code'])->exists();
                    if ($row['type'] === 'income') {
                        app(TransactionService::class)->saveIncome($row['input'], $actorId);
                    } else {
                        app(TransactionService::class)->saveExpense($row['input'], $actorId);
                    }
                    if ($before) {
                        $skipped++;

                        continue;
                    }
                }
                $inserted++;
            }
            DB::table('audit_logs')->insert([
                'user_id' => $actorId, 'action' => $preview['mode'] === 'differences' ? 'legacy_imported' : 'transactions_imported',
                'auditable_type' => $preview['mode'] === 'differences' ? LegacyReconciliation::class : Transaction::class,
                'auditable_id' => null, 'old_values' => null,
                'new_values' => json_encode(['file_sha256' => $preview['digest'], 'inserted' => $inserted, 'skipped' => $skipped]),
                'description' => 'Impor CSV terkonfirmasi tanpa mencatat isi file.', 'created_at' => now(),
            ]);

            return ['inserted' => $inserted, 'skipped' => $skipped];
        });
    }

    private function transactionRow(array $row, int $line, int $actorId): array
    {
        if (! preg_match('/\A[A-Za-z0-9._:-]{1,100}\z/', $row['source_id'])
            || ! in_array($row['type'], ['income', 'expense'], true)
            || ! preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $row['transaction_at'])
            || ! preg_match('/\A(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,2})?\z/', $row['amount'])
            || bccomp($row['amount'], '0', 2) <= 0
            || $row['title'] === '' || mb_strlen($row['title']) > 255 || mb_strlen($row['description']) > 5000) {
            throw new RuntimeException('Identitas, waktu, judul atau nominal transaksi tidak valid.');
        }
        try {
            $at = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $row['transaction_at'], 'Asia/Jakarta');
        } catch (\Throwable) {
            $at = false;
        }
        if (! $at || $at->format('Y-m-d\TH:i') !== $row['transaction_at']) {
            throw new RuntimeException('Waktu transaksi WIB tidak valid.');
        }
        $baseline = OpeningBalance::query()->first();
        if ($baseline && $at->utc()->format('Y-m-d H:i:s') < $baseline->effective_at->format('Y-m-d H:i:s')) {
            throw new RuntimeException('Transaksi mendahului saldo awal efektif.');
        }
        $category = TransactionCategory::query()->where('code', $row['category_code'])->first();
        $account = ctype_digit($row['account_id']) ? FundAccount::query()->find((int) $row['account_id']) : null;
        $method = ctype_digit($row['payment_method_id']) ? PaymentMethod::query()->find((int) $row['payment_method_id']) : null;
        if (! $category || ! $category->is_active || $category->type !== $row['type']
            || in_array($category->code, ['IN-03', 'IN-04'], true)
            || ! in_array($category->report_group, $row['type'] === 'income' ? ['friday', 'activity', 'other_income'] : ['expense'], true)
            || ! $account || ! $account->is_active || ! in_array($account->type, ['cash', 'bank'], true)
            || ! $method || ! $method->is_active || mb_strtoupper($method->name) === 'QRIS') {
            throw new RuntimeException('Mapping kategori, akun atau metode tidak aktif/belum disetujui.');
        }
        $tokenHash = hash('sha256', 'historical-import-v1:'.$row['source_id'].':'.$row['type']);
        $token = substr($tokenHash, 0, 8).'-'.substr($tokenHash, 8, 4).'-4'.substr($tokenHash, 13, 3).'-a'.substr($tokenHash, 17, 3).'-'.substr($tokenHash, 20, 12);
        $code = ($row['type'] === 'income' ? 'IN-' : 'EX-').strtoupper(str_replace('-', '', $token));
        $input = ['token' => $token, 'transaction_at' => $row['transaction_at'], 'category_id' => $category->id,
            'title' => $row['title'], 'amount' => $row['amount'], 'description' => $row['description'] ?: null,
            'payment_method_id' => $method->id];
        if ($row['type'] === 'income') {
            $input['destination_account_id'] = $account->id;
        } else {
            $input['funding_mode'] = 'single';
            $input['source_account_id'] = $account->id;
        }
        $existing = Transaction::query()->where('transaction_code', $code)->first();
        if ($existing && ($existing->created_by !== $actorId || $existing->status !== 'active' || $existing->type !== $row['type']
            || $existing->transaction_at->format('Y-m-d H:i:s') !== $at->utc()->format('Y-m-d H:i:s')
            || $existing->category_id !== $category->id || $existing->amount !== bcadd($row['amount'], '0', 2)
            || $existing->title !== $row['title'] || (string) $existing->description !== $row['description']
            || $existing->payment_method_id !== $method->id
            || ($row['type'] === 'income' ? $existing->destination_account_id : $existing->source_account_id) !== $account->id)) {
            throw new RuntimeException('ID sumber sudah dipakai untuk data berbeda.');
        }

        return ['line' => $line, 'state' => $existing ? 'duplicate' : 'new', 'code' => $code,
            'data' => ['type' => $row['type'], 'input' => $input],
            'label' => $row['source_id'].' · '.$row['title'].' · '.$row['amount']];
    }

    private function differenceRow(array $row, int $line): array
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $row['report_date']);
        if (! $date || $date->format('Y-m-d') !== $row['report_date']
            || ! preg_match('/\A-?(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,2})?\z/', $row['difference'])
            || mb_strlen($row['notes']) > 5000) {
            throw new RuntimeException('Tanggal, selisih atau catatan tidak valid.');
        }
        if ($date->format('N') !== '5') {
            throw new RuntimeException('Tanggal bukan Jumat; verifikasi sumber T-04 sebelum impor. Tanggal tidak diubah otomatis.');
        }
        $value = bcadd($row['difference'], '0', 2);
        $existing = LegacyReconciliation::query()->where('report_date', $row['report_date'])->first();
        if ($existing && ($existing->difference !== $value || (string) $existing->notes !== $row['notes'])) {
            throw new RuntimeException('Tanggal sudah ada dengan nilai berbeda.');
        }

        return ['line' => $line, 'state' => $existing ? 'duplicate' : 'new',
            'data' => ['report_date' => $row['report_date'], 'difference' => $value, 'notes' => $row['notes'] ?: null],
            'label' => $row['report_date'].' · '.$value];
    }

    private function assertMode(string $mode): void
    {
        if (! array_key_exists($mode, self::HEADERS)) {
            throw new RuntimeException('Jenis impor tidak dikenal.');
        }
    }
}
