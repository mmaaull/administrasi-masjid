<?php

namespace App\Livewire;

use App\Models\WeeklyReport;
use App\Services\ReportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ReportOverview extends Component
{
    use WithPagination;

    #[Locked]
    public string $mode;

    public string $year = '';

    public string $month = '';

    public string $reportId = '';

    public function mount(string $mode): void
    {
        abort_unless(in_array($mode, ['mingguan', 'bulanan', 'tahunan'], true), 404);
        $this->mode = $mode;
        $now = now()->setTimezone('Asia/Jakarta');
        $this->year = $now->format('Y');
        $this->month = $now->format('n');
    }

    public function applyFilters(): void
    {
        $this->checkAccess();
        $this->resetPage();
    }

    public function updatedReportId(): void
    {
        $this->resetPage();
    }

    private function checkAccess(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_active, 403);
    }

    public function render(ReportService $service)
    {
        $this->checkAccess();
        $summary = null;
        $error = null;
        try {
            if ($this->mode === 'mingguan' && $this->reportId !== '') {
                if (! ctype_digit($this->reportId)) {
                    throw ValidationException::withMessages(['reportId' => 'Pilih periode Jumat yang tersedia.']);
                }
                $summary = $service->week((int) $this->reportId);
            } elseif ($this->mode === 'bulanan') {
                $summary = $service->month($this->validatedYear(), $this->validatedMonth());
            } elseif ($this->mode === 'tahunan') {
                $summary = $service->year($this->validatedYear());
            }
        } catch (ValidationException $exception) {
            $error = collect($exception->errors())->flatten()->first();
        }

        $details = $summary ? $service->detailQuery($summary['start_utc'], $summary['end_utc'])
            ->orderByDesc('transaction_at')->orderByDesc('id')->paginate(10) : null;
        $weeks = $this->mode === 'mingguan' ? WeeklyReport::query()->orderByDesc('report_date')->get(['id', 'report_date']) : collect();

        return view('livewire.report-overview', compact('summary', 'details', 'weeks', 'error'))
            ->layout('layouts.admin', ['title' => match ($this->mode) {
                'mingguan' => 'Rekap Mingguan', 'bulanan' => 'Rekap Bulanan', default => 'Rekap Tahunan',
            }]);
    }

    private function validatedYear(): int
    {
        if (! preg_match('/\A\d{4}\z/', $this->year)) {
            throw ValidationException::withMessages(['year' => 'Tahun harus empat angka.']);
        }

        return (int) $this->year;
    }

    private function validatedMonth(): int
    {
        if (! preg_match('/\A(?:[1-9]|1[0-2])\z/', $this->month)) {
            throw ValidationException::withMessages(['month' => 'Bulan harus 1 sampai 12.']);
        }

        return (int) $this->month;
    }
}
