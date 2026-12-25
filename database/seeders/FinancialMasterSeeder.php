<?php

namespace Database\Seeders;

use App\Models\CashDenomination;
use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\TransactionCategory;
use Illuminate\Database\Seeder;

class FinancialMasterSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'IN-01', 'name' => 'Infaq Jumat', 'type' => 'income', 'report_group' => 'friday'],
            ['code' => 'IN-02', 'name' => 'Infaq Kegiatan', 'type' => 'income', 'report_group' => 'activity'],
            ['code' => 'IN-03', 'name' => 'Infaq QRIS', 'type' => 'income', 'report_group' => 'qris', 'is_active' => false],
            ['code' => 'IN-04', 'name' => 'Peminjaman Masjid', 'type' => 'income', 'report_group' => 'activity', 'is_active' => false],
            ['code' => 'EX-01', 'name' => 'Listrik', 'type' => 'expense', 'report_group' => 'expense'],
            ['code' => 'EX-02', 'name' => 'Kebersihan', 'type' => 'expense', 'report_group' => 'expense'],
        ] as $category) {
            TransactionCategory::query()->firstOrCreate(['code' => $category['code']], $category);
        }

        FundAccount::query()->firstOrCreate(['name' => 'Kas Tunai Masjid'], ['type' => 'cash']);
        FundAccount::query()->firstOrCreate(['name' => 'Rekening Masjid'], ['type' => 'bank']);

        foreach (['Cash', 'Transfer', 'QRIS'] as $method) {
            PaymentMethod::query()->firstOrCreate(['name' => $method]);
        }

        foreach ([
            ['name' => 'Besar', 'denominations' => [50000, 100000], 'sort_order' => 1],
            ['name' => 'Sedang', 'denominations' => [5000, 10000, 20000], 'sort_order' => 2],
            ['name' => 'Kecil', 'denominations' => [1000, 2000], 'sort_order' => 3],
        ] as $group) {
            CashDenomination::query()->firstOrCreate(['name' => $group['name']], $group);
        }
    }
}
