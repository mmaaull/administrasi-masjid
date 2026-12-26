<?php

namespace App\Exports;

use App\Support\Rupiah;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class ReportSpreadsheet extends DefaultValueBinder implements FromArray, WithCustomValueBinder
{
    public function __construct(private readonly array $data) {}

    public function array(): array
    {
        $data = $this->data;
        $rows = [
            [$data['mosque']['name']],
            ['Alamat', $data['mosque']['address']],
            ['Keluaran', $data['kind'] === 'history' ? 'Riwayat transaksi' : 'Laporan '.ucfirst($data['mode'])],
            ['Periode', $data['period']],
            ['Status', $data['status']],
            ['Versi', $data['version'] === null ? 'Tidak ada' : (string) $data['version']],
            ['Dibuat (WIB)', $data['generated_at']->format('d-m-Y H:i')],
            [],
            ['Komponen', 'Nominal (IDR)'],
        ];
        $book = $data['book'];
        if ($data['kind'] === 'report') {
            foreach (['opening_book_balance' => 'Saldo tulis sebelumnya', 'friday_income' => 'Infaq Jumat',
                'activity_income' => 'Infaq kegiatan', 'qris_income' => 'Infaq QRIS', 'total_infaq' => 'Infaq tulis',
                'other_income' => 'Pemasukan lain', 'total_income' => 'Total pemasukan',
                'total_expense' => 'Pengeluaran', 'closing_book_balance' => 'Saldo tulis sekarang'] as $key => $label) {
                $rows[] = [$label, $this->money($book[$key] ?? ($key === 'total_income' ? $data['income'] : ($key === 'total_expense' ? $data['expense'] : null)))];
            }
            $inspection = $data['inspection'];
            $rows[] = ['Waktu pemeriksaan (WIB)', $inspection?->counted_at?->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') ?? 'Belum tersedia'];
            foreach ($data['cash'] as $cash) {
                $rows[] = ['Cash '.$cash['name'], $this->money($cash['amount'])];
            }
            foreach (['outside_cash' => 'Uang luar', 'total_cash' => 'Total cash',
                'total_bank_balance' => 'Total rekening disesuaikan', 'actual_balance' => 'Saldo aktual',
                'difference' => 'Selisih'] as $key => $label) {
                $rows[] = [$label, $this->money($inspection?->{$key})];
            }
            foreach ($data['banks'] as $bank) {
                $rows[] = ['Rekening '.$bank['name'].' diperiksa', $this->money($bank['recorded'])];
                foreach ($bank['adjustments'] as $adjustment) {
                    $rows[] = [($adjustment['type'] === 'addition' ? 'Penambahan' : 'Pengurangan').' '.$bank['name'], $this->money($adjustment['amount']), $adjustment['reason']];
                }
                $rows[] = ['Rekening '.$bank['name'].' disesuaikan', $this->money($bank['adjusted'])];
            }
        } else {
            $rows[] = ['Pemasukan aktif', $this->money($data['income'])];
            $rows[] = ['Pengeluaran aktif', $this->money($data['expense'])];
        }

        $rows[] = [];
        $rows[] = ['Riwayat plus/minus'];
        $rows[] = ['Tanggal Jumat', 'Selisih', 'Status'];
        foreach ($data['differences'] as $difference) {
            $rows[] = [$difference['date'], $this->money($difference['amount']), $difference['status']];
        }
        if ($data['differences'] === []) {
            $rows[] = ['Belum tersedia'];
        }
        $rows[] = [];
        $rows[] = ['Waktu WIB', 'Kode/ID', 'Jenis', 'Kategori', 'Judul', 'Nominal (IDR)', 'Status'];
        foreach ($data['rows'] as $item) {
            $rows[] = [$item['date'], $item['code'], $item['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran',
                $item['category'], $item['title'], ($item['type'] === 'income' ? '+' : '−').$this->money($item['amount']), $item['status']];
        }
        if ($data['rows'] === []) {
            $rows[] = ['Belum ada transaksi pada keluaran ini'];
        }

        return $rows;
    }

    public function bindValue(Cell $cell, $value): bool
    {
        // All exported values are literal text, including user-entered titles beginning with =, +, - or @.
        $cell->setValueExplicit((string) ($value ?? ''), DataType::TYPE_STRING);

        return true;
    }

    private function money(?string $amount): string
    {
        return $amount === null ? 'Belum tersedia' : Rupiah::format($amount);
    }
}
