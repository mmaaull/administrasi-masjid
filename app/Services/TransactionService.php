<?php

namespace App\Services;

use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\WeeklyReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function saveIncome(array $input, int $actorId, ?int $id = null): Transaction
    {
        $rules = [
            'transaction_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'category_id' => ['required', 'integer'],
            'destination_account_id' => ['required', 'integer'],
            'payment_method_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'string', 'regex:/\A(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,2})?\z/'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
        $rules[$id ? 'reason' : 'token'] = $id ? ['required', 'string', 'max:500'] : ['required', 'uuid'];
        $data = Validator::make($input, $rules)->validate();
        if (bccomp($data['amount'], '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari nol.']);
        }
        $at = CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $data['transaction_at'], 'Asia/Jakarta');
        if (! $at || $at->format('Y-m-d\\TH:i') !== $data['transaction_at']) {
            throw ValidationException::withMessages(['transaction_at' => 'Waktu transaksi WIB tidak valid.']);
        }
        $utc = $at->utc()->format('Y-m-d H:i:s');
        $code = $id ? null : 'IN-'.strtoupper(str_replace('-', '', $data['token']));

        try {
            return DB::transaction(function () use ($data, $actorId, $id, $utc, $code) {
                if ($code && $existing = Transaction::query()->where('transaction_code', $code)->first()) {
                    if (! $this->sameSubmission($existing, $data, $utc, $actorId)) {
                        throw ValidationException::withMessages(['token' => 'Token formulir sudah digunakan.']);
                    }

                    return $existing;
                }
                $transaction = $id ? Transaction::query()->lockForUpdate()->findOrFail($id) : new Transaction;
                if ($id && ($transaction->type !== 'income' || $transaction->status !== 'active')) {
                    throw ValidationException::withMessages(['status' => 'Pemasukan ini tidak dapat diubah.']);
                }
                $category = TransactionCategory::query()->lockForUpdate()->find($data['category_id']);
                if (! $category || ! $category->is_active || $category->type !== 'income'
                    || ! in_array($category->report_group, ['friday', 'activity', 'other_income'], true)
                    || in_array($category->code, ['IN-03', 'IN-04'], true)) {
                    throw ValidationException::withMessages(['category_id' => 'Kategori pemasukan tidak aktif atau aturan pengakuannya belum disetujui.']);
                }
                $account = FundAccount::query()->lockForUpdate()->find($data['destination_account_id']);
                if (! $account || ! $account->is_active || ! in_array($account->type, ['cash', 'bank'], true)) {
                    throw ValidationException::withMessages(['destination_account_id' => 'Tujuan dana harus akun kas atau rekening aktif.']);
                }
                $method = PaymentMethod::query()->lockForUpdate()->find($data['payment_method_id']);
                if (! $method || ! $method->is_active || mb_strtoupper($method->name) === 'QRIS') {
                    throw ValidationException::withMessages(['payment_method_id' => 'Metode tidak aktif atau pengakuan QRIS belum disetujui.']);
                }
                $baseline = OpeningBalance::query()->first();
                if ($baseline && $utc < $baseline->effective_at->format('Y-m-d H:i:s')) {
                    throw ValidationException::withMessages(['transaction_at' => 'Waktu transaksi mendahului saldo awal efektif.']);
                }
                $before = $transaction->exists ? $this->auditValues($transaction) : null;
                $oldAt = $transaction->exists ? $transaction->transaction_at->format('Y-m-d H:i:s') : null;
                if ($code) {
                    $transaction->transaction_code = $code;
                    $transaction->created_by = $actorId;
                    $transaction->type = 'income';
                    $transaction->status = 'active';
                }
                $transaction->transaction_at = $utc;
                $transaction->category_id = $category->id;
                $transaction->report_group = $category->report_group;
                $transaction->source_account_id = null;
                $transaction->destination_account_id = $account->id;
                $transaction->payment_method_id = $method->id;
                $transaction->title = $data['title'];
                $transaction->amount = $data['amount'];
                $transaction->description = $data['description'] ?? null;
                $transaction->save();
                $this->audit($transaction, $actorId, $id ? 'updated' : 'created', $before, $data['reason'] ?? null);
                $this->markReportsAffected($oldAt ? min($oldAt, $utc) : $utc);

                return $transaction;
            });
        } catch (QueryException $exception) {
            if ($code && in_array((string) $exception->getCode(), ['23000', '23505', '19'], true)) {
                $existing = Transaction::query()->where('transaction_code', $code)->first();
                if ($existing && $this->sameSubmission($existing, $data, $utc, $actorId)) {
                    return $existing;
                }
            }
            throw $exception;
        }
    }

    public function cancelIncome(int $id, string $reason, int $actorId): Transaction
    {
        Validator::make(['reason' => $reason], ['reason' => ['required', 'string', 'max:500']])->validate();

        return DB::transaction(function () use ($id, $reason, $actorId) {
            $transaction = Transaction::query()->lockForUpdate()->findOrFail($id);
            if ($transaction->type !== 'income' || $transaction->status !== 'active') {
                throw ValidationException::withMessages(['status' => 'Pemasukan ini sudah batal atau bukan pemasukan.']);
            }
            $before = $this->auditValues($transaction);
            $transaction->status = 'cancelled';
            $transaction->cancelled_at = now();
            $transaction->cancellation_reason = $reason;
            $transaction->save();
            $this->audit($transaction, $actorId, 'cancelled', $before, $reason);
            $this->markReportsAffected($transaction->transaction_at->format('Y-m-d H:i:s'));

            return $transaction;
        });
    }

    private function markReportsAffected(string $fromUtc): void
    {
        WeeklyReport::query()->where('period_end_at', '>', $fromUtc)
            ->whereHas('currentFinal')->update(['needs_revision' => true]);
    }

    private function sameSubmission(Transaction $existing, array $data, string $utc, int $actorId): bool
    {
        return $existing->created_by === $actorId && $existing->type === 'income'
            && $existing->status === 'active'
            && $existing->transaction_at->format('Y-m-d H:i:s') === $utc
            && $existing->category_id === (int) $data['category_id']
            && $existing->destination_account_id === (int) $data['destination_account_id']
            && $existing->payment_method_id === (int) $data['payment_method_id']
            && $existing->title === $data['title']
            && bccomp($existing->amount, $data['amount'], 2) === 0
            && ($existing->description ?? '') === ($data['description'] ?? '');
    }

    private function auditValues(Transaction $transaction): array
    {
        return $transaction->only([
            'transaction_code', 'transaction_at', 'type', 'category_id', 'report_group',
            'source_account_id', 'destination_account_id', 'payment_method_id', 'title',
            'amount', 'description', 'status', 'created_by', 'cancelled_at', 'cancellation_reason',
        ]);
    }

    private function audit(Transaction $transaction, int $actorId, string $action, ?array $before, ?string $reason): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $actorId,
            'action' => $action,
            'auditable_type' => Transaction::class,
            'auditable_id' => $transaction->id,
            'old_values' => $before ? json_encode($before) : null,
            'new_values' => json_encode($this->auditValues($transaction)),
            'description' => $reason,
            'created_at' => now(),
        ]);
    }
}
