<?php

namespace App\Services;

use App\Models\ExpenseAllocation;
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
            'payment_method_id' => ['required', 'integer'],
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
                    || ! in_array($category->report_group, ['friday', 'activity', 'other_income'], true)
                    || in_array($category->code, ['IN-03', 'IN-04'], true)) {
                    throw ValidationException::withMessages(['category_id' => 'Kategori pemasukan tidak aktif atau aturan pengakuannya belum disetujui.']);
                }
                $account = FundAccount::query()->lockForUpdate()->find($data['destination_account_id']);
                if (! $account || ! $account->is_active || ! in_array($account->type, ['cash', 'bank'], true)) {
                    throw ValidationException::withMessages(['destination_account_id' => 'Tujuan dana harus akun kas atau rekening aktif.']);
                }
                $this->validateMethod((int) $data['payment_method_id']);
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
                $transaction->payment_method_id = (int) $data['payment_method_id'];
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
            'funding_mode' => ['required', 'in:single,split'],
            'source_account_id' => ['nullable', 'integer'],
            'payment_method_id' => ['nullable', 'integer'],
            'allocations' => ['array', 'max:10'],
            'allocations.*.fund_account_id' => ['required', 'integer'],
            'allocations.*.amount' => ['required', 'string', 'regex:/\A(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,2})?\z/'],
        ]);
        $split = $data['funding_mode'] === 'split';
        $allocations = $data['allocations'] ?? [];
        if ($split) {
            if (count($allocations) < 2 || ! empty($data['source_account_id']) || ! empty($data['payment_method_id'])) {
                throw ValidationException::withMessages(['allocations' => 'Pembayaran gabungan memerlukan minimal dua sumber, tanpa sumber atau metode tunggal.']);
            }
            $sum = '0.00';
            $accountIds = [];
            foreach ($allocations as $allocation) {
                if (bccomp($allocation['amount'], '0', 2) <= 0) {
                    throw ValidationException::withMessages(['allocations' => 'Setiap alokasi harus lebih dari nol.']);
                }
                $sum = bcadd($sum, $allocation['amount'], 2);
                $accountIds[] = (int) $allocation['fund_account_id'];
            }
            if (count($accountIds) !== count(array_unique($accountIds)) || bccomp($sum, $data['amount'], 2) !== 0) {
                throw ValidationException::withMessages(['allocations' => 'Sumber harus berbeda dan jumlah alokasi harus tepat sama dengan nominal.']);
            }
        } elseif (empty($data['source_account_id']) || empty($data['payment_method_id']) || $allocations !== []) {
            throw ValidationException::withMessages(['source_account_id' => 'Pembayaran tunggal memerlukan satu sumber dan metode, tanpa rincian alokasi.']);
        }
        $code = $id ? null : 'EX-'.strtoupper(str_replace('-', '', $data['token']));

        try {
            return app(LedgerReportLock::class)->run(function () use ($data, $actorId, $id, $utc, $code, $split, $allocations) {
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
                $category = TransactionCategory::query()->lockForUpdate()->find($data['category_id']);
                if (! $category || ! $category->is_active || $category->type !== 'expense' || $category->report_group !== 'expense') {
                    throw ValidationException::withMessages(['category_id' => 'Kategori pengeluaran harus aktif dan berjenis pengeluaran.']);
                }
                $sourceIds = $split ? array_column($allocations, 'fund_account_id') : [$data['source_account_id']];
                $accounts = FundAccount::query()->whereIn('id', $sourceIds)->lockForUpdate()->get();
                if ($accounts->count() !== count($sourceIds) || $accounts->contains(fn ($account) => ! $account->is_active || ! in_array($account->type, ['cash', 'bank'], true))) {
                    throw ValidationException::withMessages(['source_account_id' => 'Seluruh sumber harus akun kas atau rekening aktif.']);
                }
                if (! $split) {
                    $this->validateMethod((int) $data['payment_method_id']);
                }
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
                $transaction->source_account_id = $split ? null : (int) $data['source_account_id'];
                $transaction->destination_account_id = null;
                $transaction->payment_method_id = $split ? null : (int) $data['payment_method_id'];
                $transaction->title = $data['title'];
                $transaction->amount = $data['amount'];
                $transaction->description = $data['description'] ?? null;
                $transaction->save();
                if ($split) {
                    $keep = [];
                    foreach ($allocations as $allocation) {
                        $sourceId = (int) $allocation['fund_account_id'];
                        $keep[] = $sourceId;
                        $child = ExpenseAllocation::query()->where('transaction_id', $transaction->id)->where('fund_account_id', $sourceId)->first() ?? new ExpenseAllocation;
                        $child->transaction_id = $transaction->id;
                        $child->fund_account_id = $sourceId;
                        $child->amount = $allocation['amount'];
                        $child->save();
                    }
                    ExpenseAllocation::query()->where('transaction_id', $transaction->id)->whereNotIn('fund_account_id', $keep)->delete();
                } else {
                    ExpenseAllocation::query()->where('transaction_id', $transaction->id)->delete();
                }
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
        if ($data['funding_mode'] === 'single') {
            return $existing->source_account_id === (int) $data['source_account_id']
                && $existing->payment_method_id === (int) $data['payment_method_id']
                && ! $existing->expenseAllocations()->exists();
        }
        if ($existing->source_account_id !== null || $existing->payment_method_id !== null) {
            return false;
        }
        $stored = $existing->expenseAllocations()->pluck('amount', 'fund_account_id');
        if ($stored->count() !== count($data['allocations'])) {
            return false;
        }
        foreach ($data['allocations'] as $allocation) {
            if (! isset($stored[(int) $allocation['fund_account_id']])
                || bccomp((string) $stored[(int) $allocation['fund_account_id']], $allocation['amount'], 2) !== 0) {
                return false;
            }
        }

        return true;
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
