<?php

namespace App\Livewire;

use App\Services\MasterDataService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class MasterData extends Component
{
    use WithPagination;

    #[Locked]
    public string $kind;

    #[Locked]
    public ?int $editingId = null;

    public string $search = '';

    public string $filter = '';

    public string $typeFilter = '';

    public string $statusReason = '';

    public array $form = [];

    public function mount(string $kind): void
    {
        abort_unless(isset(MasterDataService::MODELS[$kind]), 404);
        $this->kind = $kind;
        $this->resetForm();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $this->checkAccess();
        $class = MasterDataService::MODELS[$this->kind];
        $model = $class::findOrFail($id);
        $this->editingId = $id;
        $this->form = $model->only(['code', 'name', 'type', 'report_group', 'bank_name', 'account_number', 'sort_order']);
        $this->form['reason'] = '';
        if ($this->kind === 'pecahan') {
            $this->form['denominations_input'] = implode(', ', $model->denominations);
        }
        $this->resetValidation();
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = ['code' => '', 'name' => '', 'type' => '', 'report_group' => '', 'bank_name' => '', 'account_number' => '', 'denominations_input' => '', 'sort_order' => 0, 'reason' => ''];
        $this->resetValidation();
    }

    public function save(MasterDataService $service): void
    {
        $this->checkAccess();
        try {
            $service->save($this->kind, $this->editingId, $this->form, Auth::id());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError('form.'.$field, $messages[0]);
            }

            return;
        }
        $this->resetForm();
        session()->flash('status', 'Master data berhasil disimpan.');
    }

    public function toggle(int $id, MasterDataService $service): void
    {
        $this->checkAccess();
        try {
            $service->toggle($this->kind, $id, Auth::id(), $this->statusReason);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }
        $this->statusReason = '';
        session()->flash('status', 'Status master data berhasil diperbarui.');
    }

    private function checkAccess(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_active, 403);
        abort_unless(isset(MasterDataService::MODELS[$this->kind]), 404);
    }

    public function render()
    {
        $this->checkAccess();
        $class = MasterDataService::MODELS[$this->kind];
        $query = $class::query();
        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%');
                if ($this->kind === 'kategori') {
                    $q->orWhere('code', 'like', '%'.$this->search.'%');
                }
            });
        }
        if ($this->filter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->filter === 'inactive') {
            $query->where('is_active', false);
        }
        if ($this->kind === 'kategori' && in_array($this->typeFilter, ['income', 'expense'], true)) {
            $query->where('type', $this->typeFilter);
        }
        if ($this->kind === 'akun' && in_array($this->typeFilter, ['cash', 'bank', 'clearing', 'other'], true)) {
            $query->where('type', $this->typeFilter);
        }
        $rows = $query->orderBy('name')->paginate(10);

        return view('livewire.master-data', compact('rows'))
            ->layout('layouts.admin', ['title' => 'Master Data']);
    }
}
