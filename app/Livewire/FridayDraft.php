<?php

namespace App\Livewire;

use App\Models\CashDenomination;
use App\Models\FundAccount;
use App\Models\WeeklyReportVersion;
use App\Services\FridayDraftService;
use App\Services\WeeklyReportService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class FridayDraft extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $versionId = null;

    #[Locked]
    public ?int $inspectionId = null;

    public array $form = [];

    public ?array $preview = null;

    public string $previewError = '';

    public function updatedForm(): void
    {
        $this->preview = null;
        $this->previewError = '';
    }

    public function mount(): void
    {
        $this->resetForm();
        $id = request()->query('draft');
        if (is_string($id) && ctype_digit($id)) {
            $this->open((int) $id);
        }
        $inspect = request()->query('inspect');
        if (is_string($inspect) && ctype_digit($inspect)) {
            $this->inspect((int) $inspect);
        }
    }

    public function resetForm(): void
    {
        $this->checkAccess();
        $this->versionId = null;
        $this->preview = null;
        $this->previewError = '';
        $this->form = [
            'report_date' => '', 'cutoff' => '', 'counted_at' => '', 'outside_cash' => '',
            'discrepancy_notes' => '', 'cash' => CashDenomination::query()->pluck('id')->mapWithKeys(fn ($id) => [(string) $id => ''])->all(),
            'banks' => [],
        ];
        $this->resetValidation();
    }

    public function open(int $id): void
    {
        $this->checkAccess();
        $version = WeeklyReportVersion::query()->with(['report', 'cashCounts', 'bankCounts.adjustments'])->findOrFail($id);
        abort_unless($version->status === 'draft', 403);
        $this->versionId = $id;
        $cash = CashDenomination::query()->pluck('id')->mapWithKeys(fn ($groupId) => [(string) $groupId => ''])->all();
        foreach ($version->cashCounts as $count) {
            $cash[(string) $count->cash_denomination_id] = $count->amount;
        }
        $this->form = [
            'report_date' => $version->report->report_date->format('Y-m-d'),
            'cutoff' => $version->report->period_end_at->setTimezone('Asia/Jakarta')->format('H:i'),
            'counted_at' => $version->counted_at ? $version->counted_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '',
            'outside_cash' => $version->outside_cash ?? '', 'discrepancy_notes' => $version->discrepancy_notes ?? '',
            'cash' => $cash,
            'banks' => $version->bankCounts->map(fn ($count) => [
                'fund_account_id' => (string) $count->fund_account_id,
                'recorded_balance' => $count->recorded_balance ?? '',
                'adjustments' => $count->adjustments->map->only(['type', 'amount', 'description'])->all(),
            ])->all(),
        ];
        $this->refreshPreview();
        $this->resetValidation();
    }

    public function inspect(int $id): void
    {
        $this->checkAccess();
        WeeklyReportVersion::query()->findOrFail($id);
        $this->inspectionId = $id;
    }

    public function addBank(): void
    {
        $this->checkAccess();
        if (count($this->form['banks']) < 20) {
            $this->form['banks'][] = ['fund_account_id' => '', 'recorded_balance' => '', 'adjustments' => []];
        }
    }

    public function removeBank(int $index): void
    {
        $this->checkAccess();
        array_splice($this->form['banks'], $index, 1);
        $this->preview = null;
    }

    public function addAdjustment(int $index): void
    {
        $this->checkAccess();
        if (isset($this->form['banks'][$index]) && count($this->form['banks'][$index]['adjustments']) < 30) {
            $this->form['banks'][$index]['adjustments'][] = ['type' => 'addition', 'amount' => '', 'description' => ''];
        }
    }

    public function removeAdjustment(int $bank, int $index): void
    {
        $this->checkAccess();
        if (isset($this->form['banks'][$bank])) {
            array_splice($this->form['banks'][$bank]['adjustments'], $index, 1);
            $this->preview = null;
        }
    }

    public function refreshPreview(): void
    {
        $this->checkAccess();
        $this->previewError = '';
        try {
            $this->preview = app(FridayDraftService::class)->preview($this->form);
        } catch (ValidationException $exception) {
            $this->preview = null;
            $this->previewError = collect($exception->errors())->flatten()->first() ?? 'Input belum valid.';
        } catch (DomainException|InvalidArgumentException $exception) {
            $this->preview = null;
            $this->previewError = $exception->getMessage();
        }
    }

    public function save(): void
    {
        $this->checkAccess();
        try {
            $version = app(FridayDraftService::class)->save($this->form, Auth::id(), $this->versionId);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn ($messages, $field) => ['form.'.$field => $messages])->all());
        } catch (InvalidArgumentException|DomainException $exception) {
            throw ValidationException::withMessages(['form' => $exception->getMessage()]);
        }
        $this->versionId = $version->id;
        $this->refreshPreview();
        session()->flash('status', 'Draft uji tersimpan. Data ini belum menjadi laporan resmi.');
    }

    private function checkAccess(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_active, 403);
    }

    public function render()
    {
        $inspection = $this->inspectionId ? app(WeeklyReportService::class)->review($this->inspectionId) : null;

        return view('livewire.friday-draft', [
            'inspection' => $inspection,
            'groups' => CashDenomination::query()->orderBy('sort_order')->get(),
            'accounts' => FundAccount::query()->where('type', 'bank')->orderBy('name')->get(),
            'reports' => WeeklyReportVersion::query()->with('report')
                ->orderByDesc('created_at')->paginate(10),
        ])->layout('layouts.admin', ['title' => 'Perhitungan Jumat']);
    }
}
