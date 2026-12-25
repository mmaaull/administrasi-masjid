<?php

namespace App\Services;

use App\Models\CashDenomination;
use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\TransactionCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    public const MODELS = [
        'kategori' => TransactionCategory::class,
        'akun' => FundAccount::class,
        'metode' => PaymentMethod::class,
        'pecahan' => CashDenomination::class,
    ];

    public function save(string $kind, ?int $id, array $input, int $actorId): Model
    {
        $class = self::MODELS[$kind] ?? abort(404);

        return DB::transaction(function () use ($kind, $id, $input, $actorId, $class) {
            $model = $id ? $class::query()->lockForUpdate()->findOrFail($id) : new $class;
            $rules = match ($kind) {
                'kategori' => [
                    'code' => ['required', 'string', 'max:20', Rule::unique('transaction_categories', 'code')->ignore($id)],
                    'name' => ['required', 'string', 'max:100'],
                    'type' => ['required', Rule::in(['income', 'expense'])],
                    'report_group' => ['required', Rule::in(['friday', 'activity', 'qris', 'other_income', 'expense'])],
                ],
                'akun' => [
                    'name' => ['required', 'string', 'max:100'],
                    'type' => ['required', Rule::in(['cash', 'bank', 'clearing', 'other'])],
                    'bank_name' => ['nullable', 'string', 'max:100'],
                    'account_number' => ['nullable', 'string', 'max:100'],
                ],
                'metode' => [
                    'name' => ['required', 'string', 'max:100', Rule::unique('payment_methods', 'name')->ignore($id)],
                ],
                'pecahan' => [
                    'name' => ['required', 'string', 'max:100', Rule::unique('cash_denominations', 'name')->ignore($id)],
                    'denominations_input' => ['required', 'string'],
                    'sort_order' => ['required', 'integer', 'between:0,999'],
                ],
            };
            if ($id !== null) {
                $rules['reason'] = ['required', 'string', 'max:500'];
            }
            $data = Validator::make($input, $rules)->validate();
            $reason = $data['reason'] ?? null;
            unset($data['reason']);
            if ($kind === 'kategori') {
                if (($data['type'] === 'expense') !== ($data['report_group'] === 'expense')) {
                    throw ValidationException::withMessages(['report_group' => 'Kelompok laporan tidak sesuai jenis kategori.']);
                }
                if (in_array($data['code'], ['IN-03', 'IN-04'], true) && ! $id) {
                    throw ValidationException::withMessages(['code' => 'Kategori ini menunggu keputusan aturan bisnis.']);
                }
                if ($id && in_array($model->code, ['IN-03', 'IN-04'], true)
                    && ($model->code !== $data['code'] || $model->report_group !== $data['report_group'])) {
                    throw ValidationException::withMessages(['code' => 'Klasifikasi sementara ini tidak dapat diubah.']);
                }
                if ($data['report_group'] === 'qris' && $model->code !== 'IN-03') {
                    throw ValidationException::withMessages(['report_group' => 'Kategori QRIS menunggu keputusan aturan bisnis.']);
                }
                if ($id && $model->transactions()->exists()
                    && ($model->type !== $data['type'] || $model->report_group !== $data['report_group'] || $model->code !== $data['code'])) {
                    throw ValidationException::withMessages(['type' => 'Klasifikasi kategori yang sudah dipakai tidak dapat diubah.']);
                }
            }
            if ($kind === 'akun' && $data['type'] !== 'bank'
                && (filled($data['bank_name'] ?? null) || filled($data['account_number'] ?? null))) {
                throw ValidationException::withMessages(['type' => 'Nama bank dan nomor rekening hanya untuk akun bank.']);
            }
            if ($kind === 'akun' && $id && $model->type !== $data['type']
                && ($model->outgoingTransactions()->exists() || $model->incomingTransactions()->exists()
                    || $model->expenseAllocations()->exists() || $model->bankCounts()->exists())) {
                throw ValidationException::withMessages(['type' => 'Jenis akun yang sudah dipakai tidak dapat diubah.']);
            }
            if ($kind === 'pecahan') {
                $parts = array_map('trim', explode(',', $data['denominations_input']));
                if (count($parts) !== count(array_unique($parts)) || in_array('', $parts, true)) {
                    throw ValidationException::withMessages(['denominations_input' => 'Pecahan harus unik dan dipisahkan koma.']);
                }
                foreach ($parts as $part) {
                    if (! ctype_digit($part) || (int) $part <= 0 || (int) $part > 1000000) {
                        throw ValidationException::withMessages(['denominations_input' => 'Setiap pecahan harus bilangan bulat positif maksimal 1.000.000.']);
                    }
                }
                $otherGroups = CashDenomination::query();
                if ($id) {
                    $otherGroups->whereKeyNot($id);
                }
                foreach ($otherGroups->get() as $other) {
                    if (array_intersect(array_map('intval', $parts), $other->denominations)) {
                        throw ValidationException::withMessages(['denominations_input' => 'Pecahan sudah ada dalam kelompok lain.']);
                    }
                }
                if ($id && $model->cashCounts()->exists() && $model->denominations !== array_map('intval', $parts)) {
                    throw ValidationException::withMessages(['denominations_input' => 'Kelompok yang sudah dipakai dalam laporan tidak dapat diubah.']);
                }
                unset($data['denominations_input']);
                $data['denominations'] = array_map('intval', $parts);
            }

            $before = $model->exists ? $this->auditValues($model->getAttributes()) : null;
            foreach ($data as $field => $value) {
                $model->{$field} = $value;
            }
            $model->save();
            $this->audit($model, $actorId, $before, $model->wasRecentlyCreated ? 'created' : 'updated', $reason);

            return $model;
        });
    }

    public function toggle(string $kind, int $id, int $actorId, string $reason): void
    {
        $class = self::MODELS[$kind] ?? abort(404);
        Validator::make(['reason' => $reason], ['reason' => ['required', 'string', 'max:500']])->validate();
        DB::transaction(function () use ($class, $id, $actorId, $reason) {
            $model = $class::query()->lockForUpdate()->findOrFail($id);
            if (! $model->is_active && $model instanceof TransactionCategory && in_array($model->code, ['IN-03', 'IN-04'], true)) {
                throw ValidationException::withMessages(['status' => 'Kategori ini menunggu keputusan aturan bisnis.']);
            }
            $before = $this->auditValues($model->getAttributes());
            $model->is_active = ! $model->is_active;
            $model->save();
            $this->audit($model, $actorId, $before, 'status_changed', $reason);
        });
    }

    private function audit(Model $model, int $actorId, ?array $before, string $action, ?string $reason): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $actorId,
            'action' => $action,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'old_values' => $before === null ? null : json_encode($before),
            'new_values' => json_encode($this->auditValues($model->getAttributes())),
            'description' => $reason,
            'created_at' => now(),
        ]);
    }

    private function auditValues(array $values): array
    {
        unset($values['account_number']);

        return $values;
    }
}
