<?php

namespace App\Services;

use App\Models\OpeningBalance;
use App\Models\Setting;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class MosqueSettingsService
{
    public function saveIdentity(array $input, int $actorId): void
    {
        $data = Validator::make($input, ['mosque_name' => ['required', 'string', 'max:100'], 'mosque_address' => ['nullable', 'string', 'max:500']])->validate();
        DB::transaction(function () use ($data, $actorId) {
            foreach ($data as $key => $value) {
                $setting = Setting::query()->where('key', $key)->first() ?? new Setting;
                $setting->key = $key;
                $old = $setting->exists ? ['value' => $setting->value] : null;
                $setting->value = $value ?? '';
                $setting->save();
                $this->audit($actorId, $setting, $old, ['value' => $setting->value], 'Identitas masjid diperbarui.');
            }
        });
    }

    public function saveCutoffProposal(string $time, int $actorId): void
    {
        Validator::make(['time' => $time], ['time' => ['required', 'date_format:H:i']])->validate();
        if (DB::table('transactions')->exists() || DB::table('weekly_reports')->exists()) {
            throw ValidationException::withMessages(['time' => 'Batas periode tidak dapat diubah setelah pencatatan dimulai.']);
        }
        DB::transaction(function () use ($time, $actorId) {
            $setting = Setting::query()->where('key', 'proposed_friday_boundary')->first() ?? new Setting;
            $setting->key = 'proposed_friday_boundary';
            $old = $setting->exists ? ['value' => $setting->value] : null;
            $setting->value = $time;
            $setting->save();
            $this->audit($actorId, $setting, $old, ['value' => $time], 'Usulan batas periode WIB disimpan.');
        });
    }

    public function setOpeningBalance(string $amount, string $effectiveWib, int $actorId): OpeningBalance
    {
        if (preg_match('/\A(-?)([1-9][0-9]{0,2}(?:\.[0-9]{3})+)(?:,([0-9]{1,2}))?\z/', $amount, $parts)) {
            $amount = $parts[1].str_replace('.', '', $parts[2]).'.'.($parts[3] ?? '00');
        } elseif (preg_match('/\A-?(?:0|[1-9][0-9]{0,15})(?:[.,][0-9]{1,2})?\z/', $amount)) {
            $amount = str_replace(',', '.', $amount);
        }
        try {
            $amount = Money::normalize($amount);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => 'Format saldo tidak valid. Gunakan contoh 12.345.678 atau 12345678.00; maksimal 16 angka utama dan 2 angka desimal.']);
        }
        try {
            $local = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $effectiveWib, 'Asia/Jakarta');
        } catch (\Throwable) {
            $local = false;
        }
        if (! $local || $local->format('Y-m-d\TH:i') !== $effectiveWib) {
            throw ValidationException::withMessages(['effective_at' => 'Waktu efektif WIB tidak valid.']);
        }
        $db = DB::connection();
        $mysql = $db->getDriverName() === 'mysql';
        if ($mysql && (int) $db->selectOne("SELECT GET_LOCK('opening_balance_baseline', 10) AS acquired")->acquired !== 1) {
            throw ValidationException::withMessages(['amount' => 'Saldo awal sedang diproses. Coba lagi.']);
        }
        try {
            return $db->transaction(function () use ($amount, $local, $actorId) {
                if (DB::table('transactions')->exists() || DB::table('weekly_reports')->exists()) {
                    throw ValidationException::withMessages(['amount' => 'Saldo awal tidak dapat diubah setelah pencatatan dimulai.']);
                }
                $all = OpeningBalance::query()->lockForUpdate()->get();
                if ($all->count() > 1) {
                    throw ValidationException::withMessages(['amount' => 'Terdapat lebih dari satu saldo awal.']);
                }
                $balance = $all->first() ?? new OpeningBalance;
                $old = $balance->exists ? ['amount' => $balance->amount, 'effective_at' => $balance->effective_at?->toIso8601String()] : null;
                $balance->amount = $amount;
                $balance->effective_at = $local->utc();
                $balance->save();
                $this->audit($actorId, $balance, $old, ['amount' => $balance->amount, 'effective_at' => $balance->effective_at->toIso8601String()], 'Saldo awal efektif diperbarui.');

                return $balance;
            });
        } finally {
            if ($mysql) {
                $db->select("SELECT RELEASE_LOCK('opening_balance_baseline')");
            }
        }
    }

    public function readyForOfficialReports(): bool
    {
        return OpeningBalance::query()->count() === 1
            && Setting::query()->where('key', 'period_cutoff_time')->exists()
            && Setting::query()->where('key', 'opening_balance_approved')->where('value', '1')->exists();
    }

    private function audit(int $actorId, object $model, ?array $old, array $new, string $reason): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $actorId, 'action' => $old === null ? 'created' : 'updated',
            'auditable_type' => $model::class, 'auditable_id' => $model->id,
            'old_values' => $old === null ? null : json_encode($old),
            'new_values' => json_encode($new), 'description' => $reason, 'created_at' => now(),
        ]);
    }
}
