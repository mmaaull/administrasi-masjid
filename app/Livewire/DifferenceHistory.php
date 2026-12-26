<?php

namespace App\Livewire;

use App\Models\WeeklyReport;
use App\Services\DifferenceHistoryService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class DifferenceHistory extends Component
{
    use WithPagination;

    public string $from = '';

    public string $until = '';

    #[Locked]
    public ?int $detailReportId = null;

    public function updatedFrom(): void
    {
        $this->resetPage();
        $this->detailReportId = null;
    }

    public function updatedUntil(): void
    {
        $this->resetPage();
        $this->detailReportId = null;
    }

    public function detail(int $reportId): void
    {
        $this->checkAccess();
        WeeklyReport::query()->whereHas('currentFinal')->findOrFail($reportId);
        $this->detailReportId = $reportId;
    }

    private function checkAccess(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_active, 403);
    }

    public function render(DifferenceHistoryService $service)
    {
        $this->checkAccess();
        $filterError = null;
        try {
            $query = $service->query($this->from, $this->until);
        } catch (ValidationException $exception) {
            $filterError = collect($exception->errors())->flatten()->first();
            $query = $service->query()->whereRaw('1 = 0');
        }
        $chart = $service->combinedChart($query, $filterError ? '9999-12-31' : $this->from, $this->until);
        $rows = (clone $query)->orderByDesc('weekly_reports.report_date')
            ->orderByDesc('weekly_report_versions.id')->paginate(10);
        $legacyRows = Schema::hasTable('legacy_reconciliations')
            ? $service->legacyQuery($filterError ? '9999-12-31' : $this->from, $this->until)
                ->orderByDesc('report_date')->paginate(10, ['*'], 'legacyPage')
            : new LengthAwarePaginator([], 0, 10, 1, ['pageName' => 'legacyPage']);
        $detail = $this->detailReportId ? WeeklyReport::query()->with([
            'versions' => fn ($query) => $query->whereIn('status', ['final', 'superseded'])->orderByDesc('version_number'),
        ])->whereHas('currentFinal')->find($this->detailReportId) : null;

        return view('livewire.difference-history', compact('rows', 'legacyRows', 'chart', 'detail', 'service', 'filterError'))
            ->layout('layouts.admin', ['title' => 'Riwayat Plus/Minus']);
    }
}
