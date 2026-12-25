<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditRedactor;
use App\Support\WibDateFilter;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class AuditHistory extends Component
{
    use WithPagination;

    public string $actionFilter = '';

    public string $entityFilter = '';

    public string $actorFilter = '';

    public string $from = '';

    public string $until = '';

    #[Locked]
    public ?int $detailId = null;

    public function updatedActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedEntityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActorFilter(): void
    {
        $this->resetPage();
    }

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedUntil(): void
    {
        $this->resetPage();
    }

    public function detail(int $id): void
    {
        $this->checkAccess();
        AuditLog::query()->findOrFail($id);
        $this->detailId = $id;
    }

    private function checkAccess(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_active, 403);
    }

    public function render()
    {
        $this->checkAccess();
        $query = AuditLog::query();
        if ($this->actionFilter !== '') {
            $query->where('action', $this->actionFilter);
        }
        if ($this->entityFilter !== '') {
            $query->where('auditable_type', $this->entityFilter);
        }
        if (ctype_digit($this->actorFilter) && $this->actorFilter !== '') {
            $query->where('user_id', (int) $this->actorFilter);
        }
        WibDateFilter::apply($query, 'created_at', $this->from, $this->until);
        $rows = $query->with('user')->orderByDesc('created_at')->orderByDesc('id')->paginate(10);
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');
        $entities = AuditLog::query()->distinct()->orderBy('auditable_type')->pluck('auditable_type');
        $actors = User::query()->whereIn('id', AuditLog::query()->select('user_id'))->orderBy('name')->get(['id', 'name']);
        $detail = $this->detailId ? AuditLog::query()->with('user')->find($this->detailId) : null;
        $oldValues = $detail && $detail->old_values !== null ? json_encode(AuditRedactor::redact($detail->old_values), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : null;
        $newValues = $detail && $detail->new_values !== null ? json_encode(AuditRedactor::redact($detail->new_values), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : null;

        return view('livewire.audit-history', compact('rows', 'actions', 'entities', 'actors', 'detail', 'oldValues', 'newValues'))
            ->layout('layouts.admin', ['title' => 'Riwayat Aktivitas']);
    }
}
