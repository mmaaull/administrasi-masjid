<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\WeeklyReportVersion;
use App\Support\Money;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ExportService
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly TransactionService $transactions,
        private readonly DifferenceHistoryService $differences,
    ) {}

    public function report(string $mode, array $input): array
    {
        $data = Validator::make($input, [
            'report' => ['nullable', 'integer', 'min:1'],
            'version' => ['nullable', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ])->validate();
        $today = CarbonImmutable::now('Asia/Jakarta');
        $year = (int) ($data['year'] ?? $today->year);
        $month = (int) ($data['month'] ?? $today->month);
        if ($mode === 'mingguan') {
            if (empty($data['report'])) {
                throw ValidationException::withMessages(['report' => 'Pilih periode Jumat yang tersimpan.']);
            }
            $summary = $this->reports->week((int) $data['report']);
            $label = 'Jumat '.$summary['report']->report_date->format('d-m-Y');
            $slug = $summary['report']->report_date->format('Y-m-d');
        } elseif ($mode === 'bulanan') {
            $summary = $this->reports->month($year, $month);
            $label = CarbonImmutable::create($year, $month, 1)->locale('id')->translatedFormat('F Y');
            $slug = sprintf('%04d-%02d', $year, $month);
        } elseif ($mode === 'tahunan') {
            $summary = $this->reports->year($year);
            $label = (string) $year;
            $slug = (string) $year;
        } else {
            abort(404);
        }

        $version = null;
        if (isset($data['version'])) {
            if ($mode !== 'mingguan') {
                throw ValidationException::withMessages(['version' => 'Versi hanya berlaku untuk laporan Jumat.']);
            }
            $version = WeeklyReportVersion::query()->with(['cashCounts', 'bankCounts.adjustments'])
                ->where('weekly_report_id', $summary['report']->id)->findOrFail((int) $data['version']);
            $this->assertRowLimit($version->items()->count());
            $version->load('items');
        }

        $inspection = $version ?? $summary['last_inspection'] ?? null;
        if ($inspection && $inspection !== $version) {
            $inspection->load(['cashCounts', 'bankCounts.adjustments']);
        }
        $book = $version ? $this->versionBook($version) : ($summary['book'] ?? $this->fallbackBook($summary));
        $rows = $version
            ? $version->items->map(fn ($item) => [
                'date' => $item->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i'),
                'code' => (string) $item->transaction_id,
                'type' => $item->transaction_type,
                'category' => $item->category_name ?? '',
                'title' => $item->title,
                'amount' => $item->amount,
                'status' => 'Snapshot',
            ])->all()
            : $this->reportRows($summary);

        $finalForHistory = $mode === 'mingguan' ? $summary['final'] : null;
        $differences = $mode === 'mingguan'
            ? ($finalForHistory && $finalForHistory->difference !== null ? [[
                'date' => $summary['report']->report_date->format('d-m-Y'),
                'amount' => $finalForHistory->difference,
                'status' => $this->versionStatus($finalForHistory, (bool) $summary['report']->needs_revision),
            ]] : [])
            : $this->differenceRows($summary['calendar_start_wib'], CarbonImmutable::parse($summary['calendar_end_exclusive_wib'], 'Asia/Jakarta')->subDay()->format('Y-m-d'));

        return [
            'kind' => 'report', 'mode' => $mode, 'period' => $label, 'slug' => $slug,
            'mosque' => $this->mosque(), 'generated_at' => CarbonImmutable::now('Asia/Jakarta'),
            'status' => $version ? $this->versionStatus($version, (bool) $summary['report']->needs_revision) : 'Pembukuan hidup · sementara',
            'version' => $version?->version_number, 'start_utc' => $summary['start_utc'], 'end_utc' => $summary['end_utc'],
            'book' => $book, 'book_error' => $version ? null : $summary['book_error'],
            'income' => $version ? $version->total_income : $summary['total_income'],
            'expense' => $version ? $version->total_expense : $summary['total_expense'],
            'inspection' => $inspection, 'cash' => $this->cashRows($inspection), 'banks' => $this->bankRows($inspection),
            'rows' => $rows, 'differences' => $differences,
            'filename' => 'laporan-'.$mode.'-'.$slug.($version ? '-v'.$version->version_number : '-ledger'),
        ];
    }

    public function history(array $input): array
    {
        $data = Validator::make($input, [
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:all,income,expense'],
            'status' => ['nullable', 'in:all,active,cancelled'],
            'category' => ['nullable', 'integer', 'min:1'],
            'account' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();
        if (isset($data['from'], $data['until']) && $data['from'] > $data['until']) {
            throw ValidationException::withMessages(['until' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }
        $filters = [
            'search' => $data['search'] ?? '', 'status' => $data['status'] ?? 'all',
            'category' => (string) ($data['category'] ?? ''), 'account' => (string) ($data['account'] ?? ''),
            'from' => $data['from'] ?? '', 'until' => $data['until'] ?? '',
        ];
        $query = $this->transactions->filteredQuery($data['type'] ?? 'all', $filters);
        $this->assertRowLimit((clone $query)->count());
        $income = $this->transactions->activeTotal((clone $query)->where('type', 'income'));
        $expense = $this->transactions->activeTotal((clone $query)->where('type', 'expense'));
        $rows = $query->with(['category', 'sourceAccount', 'destinationAccount', 'expenseAllocations.fundAccount'])
            ->orderByDesc('transaction_at')->orderByDesc('id')->get()->map(fn ($item) => [
                'date' => $item->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i'),
                'code' => $item->transaction_code,
                'type' => $item->type,
                'category' => $item->category?->name ?? '',
                'title' => $item->title,
                'amount' => $item->amount,
                'status' => $item->status === 'active' ? 'Aktif' : 'Dibatalkan',
            ])->all();

        return [
            'kind' => 'history', 'mode' => 'riwayat', 'period' => trim(($filters['from'] ?: 'awal').' s.d. '.($filters['until'] ?: 'akhir')),
            'slug' => CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d-His'), 'mosque' => $this->mosque(),
            'generated_at' => CarbonImmutable::now('Asia/Jakarta'), 'status' => 'Riwayat transaksi · salinan saat dibuat',
            'version' => null, 'start_utc' => null, 'end_utc' => null, 'book' => null, 'book_error' => null,
            'income' => $income, 'expense' => $expense, 'inspection' => null, 'cash' => [], 'banks' => [],
            'rows' => $rows, 'differences' => [], 'filters' => $filters,
            'filename' => 'riwayat-transaksi-'.CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d-His'),
        ];
    }

    public function whatsapp(array $data): string
    {
        $lines = [$data['mosque']['name'], 'Laporan '.ucfirst($data['mode']).' · '.$data['period'], 'Status: '.$data['status'],
            'Dibuat: '.$data['generated_at']->format('d-m-Y H:i').' WIB'];
        if ($data['version'] !== null) {
            $lines[] = 'Versi: '.$data['version'];
        }
        if ($data['kind'] === 'history') {
            $lines[] = 'Pemasukan aktif: +'.Rupiah::format($data['income']);
            $lines[] = 'Pengeluaran aktif: −'.Rupiah::format($data['expense']);
            foreach ($data['rows'] as $row) {
                $lines[] = $row['date'].' · '.$row['code'].' · '.$row['status'].' · '.$row['title'].' · '.($row['type'] === 'income' ? '+' : '−').Rupiah::format($row['amount']);
            }

            return implode("\n", $lines);
        }
        $book = $data['book'];
        $lines[] = 'Saldo tulis sebelumnya: '.$this->money($book['opening_book_balance'] ?? null);
        $lines[] = 'Infaq Jumat: '.$this->money($book['friday_income'] ?? null);
        $lines[] = 'Infaq kegiatan: '.$this->money($book['activity_income'] ?? null);
        $lines[] = 'Infaq QRIS: '.$this->money($book['qris_income'] ?? null);
        $lines[] = 'Infaq tulis: '.$this->money($book['total_infaq'] ?? null);
        $lines[] = 'Pemasukan lain: '.$this->money($book['other_income'] ?? null);
        $lines[] = 'Total pemasukan: '.$this->money($data['income']);
        $lines[] = 'Pengeluaran: −'.$this->money($data['expense']);
        $lines[] = 'Saldo tulis sekarang: '.$this->money($book['closing_book_balance'] ?? null);
        $inspection = $data['inspection'];
        $lines[] = 'Pemeriksaan aktual: '.($inspection?->counted_at?->setTimezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB' ?: 'Belum tersedia');
        foreach ($data['cash'] as $cash) {
            $lines[] = 'Cash '.$cash['name'].': '.$this->money($cash['amount']);
        }
        $lines[] = 'Uang luar: '.$this->money($inspection?->outside_cash);
        $lines[] = 'Total cash: '.$this->money($inspection?->total_cash);
        foreach ($data['banks'] as $bank) {
            $lines[] = 'Rekening '.$bank['name'].' diperiksa: '.$this->money($bank['recorded']);
            foreach ($bank['adjustments'] as $adjustment) {
                $lines[] = '  '.($adjustment['type'] === 'addition' ? 'Penambahan' : 'Pengurangan').' '.$this->money($adjustment['amount']).' · '.$adjustment['reason'];
            }
            $lines[] = 'Rekening '.$bank['name'].' disesuaikan: '.$this->money($bank['adjusted']);
        }
        $lines[] = 'Total rekening: '.$this->money($inspection?->total_bank_balance);
        $lines[] = 'Saldo aktual: '.$this->money($inspection?->actual_balance);
        $lines[] = 'Selisih: '.$this->money($inspection?->difference);
        $lines[] = 'Riwayat plus/minus:';
        foreach ($data['differences'] as $difference) {
            $lines[] = $difference['date'].' · '.$this->money($difference['amount']).' · '.$difference['status'];
        }
        if ($data['differences'] === []) {
            $lines[] = 'Belum tersedia';
        }

        return implode("\n", $lines);
    }

    private function versionBook(WeeklyReportVersion $version): array
    {
        return collect(['opening_book_balance', 'friday_income', 'activity_income', 'qris_income', 'total_infaq',
            'other_income', 'total_income', 'total_expense', 'closing_book_balance'])
            ->mapWithKeys(fn ($key) => [$key => $version->{$key}])->all();
    }

    private function fallbackBook(array $summary): array
    {
        $book = ['opening_book_balance' => null, 'friday_income' => '0.00', 'activity_income' => '0.00',
            'qris_income' => '0.00', 'total_infaq' => '0.00', 'other_income' => '0.00',
            'total_income' => $summary['total_income'], 'total_expense' => $summary['total_expense'],
            'closing_book_balance' => null];
        foreach ($summary['categories'] as $category) {
            if ($category['type'] !== 'income') {
                continue;
            }
            $field = match ($category['report_group']) {
                'friday' => 'friday_income', 'activity' => 'activity_income',
                'qris' => 'qris_income', 'other_income' => 'other_income',
                default => throw new DomainException('Kelompok pemasukan historis tidak valid untuk export.'),
            };
            $book[$field] = Money::add($book[$field], $category['amount']);
        }
        $book['total_infaq'] = Money::add(Money::add($book['friday_income'], $book['activity_income']), $book['qris_income']);

        return $book;
    }

    private function reportRows(array $summary): array
    {
        $query = $this->reports->detailQuery($summary['start_utc'], $summary['end_utc']);
        $this->assertRowLimit((clone $query)->count());

        return $query
            ->orderByDesc('transaction_at')->orderByDesc('id')->get()->map(fn ($item) => [
                'date' => $item->transaction_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i'),
                'code' => $item->transaction_code,
                'type' => $item->type,
                'category' => $item->category?->name ?? '',
                'title' => $item->title,
                'amount' => $item->amount,
                'status' => 'Aktif',
            ])->all();
    }

    private function assertRowLimit(int $count): void
    {
        $limit = max(1, (int) config('export.max_rows'));
        if ($count > $limit) {
            throw ValidationException::withMessages(['filter' => "Hasil memiliki $count baris; persempit periode atau filter hingga maksimal $limit baris untuk keluaran."]);
        }
    }

    private function differenceRows(string $from, string $until): array
    {
        return $this->differences->query($from, $until)->whereNotNull('weekly_report_versions.difference')
            ->orderBy('weekly_reports.report_date')->get()->map(fn ($version) => [
                'date' => $version->report->report_date->format('d-m-Y'),
                'amount' => $version->difference,
                'status' => $this->versionStatus($version, (bool) $version->report->needs_revision),
            ])->all();
    }

    private function cashRows(?WeeklyReportVersion $version): array
    {
        return $version?->cashCounts->map(fn ($count) => ['name' => $count->denomination_name,
            'amount' => $count->amount])->all() ?? [];
    }

    private function bankRows(?WeeklyReportVersion $version): array
    {
        return $version?->bankCounts->map(fn ($count) => [
            'name' => $count->account_name, 'recorded' => $count->recorded_balance,
            'adjusted' => $count->adjusted_balance,
            'adjustments' => $count->adjustments->map(fn ($adjustment) => [
                'type' => $adjustment->type, 'amount' => $adjustment->amount,
                'reason' => $adjustment->description,
            ])->all(),
        ])->all() ?? [];
    }

    private function versionStatus(WeeklyReportVersion $version, bool $needsRevision): string
    {
        return match ($version->status) {
            'final' => 'Final berlaku'.($needsRevision ? ' · Perlu revisi' : ''),
            'superseded' => 'Versi digantikan',
            default => 'Draft uji · belum disetujui',
        };
    }

    private function mosque(): array
    {
        $values = Setting::query()->whereIn('key', ['mosque_name', 'mosque_address'])->pluck('value', 'key');

        return ['name' => ($values['mosque_name'] ?? '') ?: 'Administrasi Masjid', 'address' => $values['mosque_address'] ?? ''];
    }

    private function money(?string $amount): string
    {
        return $amount === null ? 'Belum tersedia' : Rupiah::format($amount);
    }
}
