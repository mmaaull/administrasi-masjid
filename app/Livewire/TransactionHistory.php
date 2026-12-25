<?php

namespace App\Livewire;

use App\Models\FundAccount;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\TransactionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class TransactionHistory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = 'all';

    public string $statusFilter = 'all';

    public string $categoryFilter = '';

    public string $accountFilter = '';

    public string $from = '';

    public string $until = '';

    #[Locked]
    public ?int $detailId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedAccountFilter(): void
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
        Transaction::query()->whereIn('type', ['income', 'expense'])->findOrFail($id);
        $this->detailId = $id;
    }

    private function checkAccess(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_active, 403);
    }

    public function render(TransactionService $service)
    {
        $this->checkAccess();
        $query = $service->filteredQuery($this->typeFilter, [
            'search' => $this->search, 'status' => $this->statusFilter,
            'category' => $this->categoryFilter, 'account' => $this->accountFilter,
            'from' => $this->from, 'until' => $this->until,
        ]);
        $incomeTotal = $service->activeTotal((clone $query)->where('type', 'income'));
        $expenseTotal = $service->activeTotal((clone $query)->where('type', 'expense'));
        $rows = $query->with(['category', 'sourceAccount', 'destinationAccount', 'paymentMethod', 'expenseAllocations.fundAccount'])
            ->orderByDesc('transaction_at')->orderByDesc('id')->paginate(10);
        $categories = TransactionCategory::query()->orderBy('name')->get();
        $accounts = FundAccount::query()->orderBy('name')->get();
        $detail = $this->detailId ? Transaction::query()->with(['category', 'sourceAccount', 'destinationAccount', 'paymentMethod', 'expenseAllocations.fundAccount'])
            ->whereIn('type', ['income', 'expense'])->find($this->detailId) : null;

        return view('livewire.transaction-history', compact('rows', 'categories', 'accounts', 'detail', 'incomeTotal', 'expenseTotal'))
            ->layout('layouts.admin', ['title' => 'Riwayat Transaksi']);
    }
}
