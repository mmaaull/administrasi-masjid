<?php

namespace App\Services;

use App\Models\FundAccount;
use App\Models\OpeningBalance;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\WeeklyReport;
use App\Support\WibDateFilter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function incomeAccountTypes(?string $categoryCode): array
    {
        return match ($categoryCode) {
            null => [],
            'IN-01' => ['cash'],
            'IN-03' => ['bank'],
            default => ['cash', 'bank'],
        };
    }

    private function validatedInput(array $input, ?int $id, array $extraRules): array
    {
        $rules = array_merge([
            'transaction_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'category_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'string', 'regex:/\A(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,2})?\z/'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], $extraRules);
        $rules[$id ? 'reason' : 'token'] = $id ? ['required', 'string', 'max:500'] : ['required', 'uuid'];
        $data = Validator::make($input, $rules)->validate();
        if (bccomp($data['amount'], '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari nol.']);
        }
        $at = CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $data['transaction_at'], 'Asia/Jakarta');
        if (! $at || $at->format('Y-m-d\\TH:i') !== $data['transaction_at']) {
            throw ValidationException::withMessages(['transaction_at' => 'Waktu transaksi WIB tidak valid.']);
        }

        return [$data, $at->utc()->format('Y-m-d H:i:s')];
    }

    private function validateMethod(int $id): void
    {
        $method = PaymentMethod::query()->lockForUpdate()->find($id);
        if (! $method || ! $method->is_active || mb_strtoupper($method->name) === 'QRIS') {
            throw ValidationException::withMessages(['payment_method_id' => 'Metode tidak aktif atau aturan QRIS belum ditetapkan.']);
        }
    }

    private function assertAfterBaseline(string $utc): void
    {
        $baseline = OpeningBalance::query()->first();
        if ($baseline && $utc < $baseline->effective_at->format('Y-m-d H:i:s')) {
            throw ValidationException::withMessages(['transaction_at' => 'Waktu transaksi mendahului saldo awal efektif.']);
        }
    }

    public function filteredQuery(?string $type, array $filters): Builder
    {
        $query = Transaction::query()->whereIn('type', ['income', 'expense']);
        if (in_array($type, ['income', 'expense'], true)) {
            $query->where('type', $type);
        }
        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $needle = addcslashes($search, '%_\\');
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$needle.'%')
                ->orWhere('transaction_code', 'like', '%'.$needle.'%'));
        }
        if (in_array($filters['status'] ?? null, ['active', 'cancelled'], true)) {
            $query->where('status', $filters['status']);
        }
        if (ctype_digit((string) ($filters['category'] ?? '')) && (string) $filters['category'] !== '') {
            $query->where('category_id', (int) $filters['category']);
        }
        WibDateFilter::apply($query, 'transaction_at', $filters['from'] ?? '', $filters['until'] ?? '');
        if (ctype_digit((string) ($filters['account'] ?? '')) && (string) $filters['account'] !== '') {
            $accountId = (int) $filters['account'];
            $query->where(function (Builder $builder) use ($accountId) {
                $builder->where('source_account_id', $accountId)
                    ->orWhere('destination_account_id', $accountId)
                    ->orWhereHas('expenseAllocations', fn (Builder $allocations) => $allocations->where('fund_account_id', $accountId));
            });
        }

        return $query;
    }

    public function activeTotal(Builder $query): string
    {
        $total = '0.00';
        foreach ((clone $query)->where('status', 'active')->select('amount')->cursor() as $transaction) {
            $total = bcadd($total, $transaction->amount, 2);
        }

        return $total;
    }

    public function saveIncome(array $input, int $actorId, ?int $id = null): Transaction
    {
        [$data, $utc] = $this->validatedInput($input, $id, [
            'destination_account_id' => ['required', 'integer'],
            'payment_method_id' => ['nullable', 'integer'],
        ]);
        $code = $id ? null : 'IN-'.strtoupper(str_replace('-', '', $data['token']));

        try {
            return app(LedgerReportLock::class)->run(function () use ($data, $actorId, $id, $utc, $code) {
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
                    || ! in_array($category->report_group, ['friday', 'activity', 'qris', 'other_income'], true)
                    || $category->code === 'IN-04'
                    || ($category->report_group === 'qris' && $category->code !== 'IN-03')) {
                    throw ValidationException::withMessages(['category_id' => 'Kategori pemasukan tidak aktif atau aturan pengakuannya belum disetujui.']);
                }
                $account = FundAccount::query()->lockForUpdate()->find($data['destination_account_id']);
                $allowedAccountTypes = $this->incomeAccountTypes($category->code);
                if (! $account || ! $account->is_active || ! in_array($account->type, $allowedAccountTypes, true)) {
                    throw ValidationException::withMessages(['destination_account_id' => 'Tujuan dana tidak sesuai kategori atau akun tidak aktif.']);
                }
                if (isset($data['payment_method_id'])) {
                    $this->validateMethod((int) $data['payment_method_id']);
                }
                $paymentMethodId = array_key_exists('payment_method_id', $data)
                    ? ($data['payment_method_id'] === null ? null : (int) $data['payment_method_id'])
                    : ($id && $transaction->category_id === (int) $data['category_id']
                        && $transaction->destination_account_id === (int) $data['destination_account_id']
                            ? $transaction->payment_method_id : null);
                $this->assertAfterBaseline($utc);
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
                $transaction->payment_method_id = $paymentMethodId;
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
        return $this->cancelTransaction($id, $reason, $actorId, 'income');
    }

    public function cancelExpense(int $id, string $reason, int $actorId): Transaction
    {
        return $this->cancelTransaction($id, $reason, $actorId, 'expense');
    }

    private function cancelTransaction(int $id, string $reason, int $actorId, string $type): Transaction
    {
        Validator::make(['reason' => $reason], ['reason' => ['required', 'string', 'max:500']])->validate();

        return app(LedgerReportLock::class)->run(function () use ($id, $reason, $actorId, $type) {
            $transaction = Transaction::query()->lockForUpdate()->findOrFail($id);
            if ($transaction->type !== $type || $transaction->status !== 'active') {
                throw ValidationException::withMessages(['status' => 'Transaksi ini sudah batal atau jenisnya tidak sesuai.']);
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

    public function saveExpense(array $input, int $actorId, ?int $id = null): Transaction
    {
        [$data, $utc] = $this->validatedInput($input, $id, [
            'funding_mode' => ['sometimes', 'in:single'],
            'source_account_id' => ['required', 'integer'],
            'payment_method_id' => ['nullable', 'integer'],
            'allocations' => ['prohibited'],
        ]);
        $code = $id ? null : 'EX-'.strtoupper(str_replace('-', '', $data['token']));

        try {
            return app(LedgerReportLock::class)->run(function () use ($data, $actorId, $id, $utc, $code) {
                if ($code && $existing = Transaction::query()->where('transaction_code', $code)->first()) {
                    if (! $this->sameExpenseSubmission($existing, $data, $utc, $actorId)) {
                        throw ValidationException::withMessages(['token' => 'Token formulir sudah digunakan.']);
                    }

                    return $existing;
                }
                $transaction = $id ? Transaction::query()->lockForUpdate()->findOrFail($id) : new Transaction;
                if ($id && ($transaction->type !== 'expense' || $transaction->status !== 'active')) {
                    throw ValidationException::withMessages(['status' => 'Pengeluaran ini tidak dapat diubah.']);
                }
                if ($id && $transaction->expenseAllocations()->exists()) {
                    throw ValidationException::withMessages(['status' => 'Pengeluaran gabungan lama tidak dapat diedit melalui form ini.']);
                }
                $category = TransactionCategory::query()->lockForUpdate()->find($data['category_id']);
                $legacyCategoryUnchanged = $id && $transaction->category_id === (int) $data['category_id'];
                if (! $category || ! $category->is_active || $category->type !== 'expense' || $category->report_group !== 'expense'
                    || (! in_array($category->code, ['EX-03', 'EX-04', 'EX-05'], true) && ! $legacyCategoryUnchanged)) {
                    throw ValidationException::withMessages(['category_id' => 'Kategori pengeluaran harus aktif dan berjenis pengeluaran.']);
                }
                $account = FundAccount::query()->lockForUpdate()->find($data['source_account_id']);
                if (! $account || ! $account->is_active || ! in_array($account->type, ['cash', 'bank'], true)) {
                    throw ValidationException::withMessages(['source_account_id' => 'Sumber pembayaran harus kas atau rekening aktif.']);
                }
                if (isset($data['payment_method_id'])) {
                    $this->validateMethod((int) $data['payment_method_id']);
                }
                $paymentMethodId = array_key_exists('payment_method_id', $data)
                    ? ($data['payment_method_id'] === null ? null : (int) $data['payment_method_id'])
                    : ($id && $legacyCategoryUnchanged && $transaction->source_account_id === $account->id
                        ? $transaction->payment_method_id : null);
                $this->assertAfterBaseline($utc);
                $before = $transaction->exists ? $this->auditValues($transaction) : null;
                $oldAt = $transaction->exists ? $transaction->transaction_at->format('Y-m-d H:i:s') : null;
                if ($code) {
                    $transaction->transaction_code = $code;
                    $transaction->created_by = $actorId;
                    $transaction->type = 'expense';
                    $transaction->status = 'active';
                }
                $transaction->transaction_at = $utc;
                $transaction->category_id = $category->id;
                $transaction->report_group = 'expense';
                $transaction->source_account_id = $account->id;
                $transaction->destination_account_id = null;
                $transaction->payment_method_id = $paymentMethodId;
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
                if ($existing && $this->sameExpenseSubmission($existing, $data, $utc, $actorId)) {
                    return $existing;
                }
            }
            throw $exception;
        }
    }

    private function sameExpenseSubmission(Transaction $existing, array $data, string $utc, int $actorId): bool
    {
        if ($existing->type !== 'expense' || $existing->created_by !== $actorId || $existing->status !== 'active'
            || $existing->transaction_at->format('Y-m-d H:i:s') !== $utc
            || $existing->category_id !== (int) $data['category_id'] || $existing->title !== $data['title']
            || bccomp($existing->amount, $data['amount'], 2) !== 0
            || ($existing->description ?? '') !== ($data['description'] ?? '')) {
            return false;
        }

        return $existing->source_account_id === (int) $data['source_account_id']
            && $existing->payment_method_id === (isset($data['payment_method_id']) ? (int) $data['payment_method_id'] : null)
            && ! $existing->expenseAllocations()->exists();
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
            && $existing->payment_method_id === (isset($data['payment_method_id']) ? (int) $data['payment_method_id'] : null)
            && $existing->title === $data['title']
            && bccomp($existing->amount, $data['amount'], 2) === 0
            && ($existing->description ?? '') === ($data['description'] ?? '');
    }

    private function auditValues(Transaction $transaction): array
    {
        $values = $transaction->only([
            'transaction_code', 'transaction_at', 'type', 'category_id', 'report_group',
            'source_account_id', 'destination_account_id', 'payment_method_id', 'title',
            'amount', 'description', 'status', 'created_by', 'cancelled_at', 'cancellation_reason',
        ]);
        if ($transaction->type === 'expense') {
            $values['allocations'] = $transaction->expenseAllocations()->orderBy('fund_account_id')->get()
                ->map(fn ($item) => ['fund_account_id' => $item->fund_account_id, 'amount' => $item->amount])->all();
        }

        return $values;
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
