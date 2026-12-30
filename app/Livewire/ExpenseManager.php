<?php

namespace App\Livewire;

use App\Models\FundAccount;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\TransactionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ExpenseManager extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $detailId = null;

    #[Locked]
    public string $token = '';

    public array $form = [];

    public string $search = '';

    public string $from = '';

    public string $until = '';

    public string $categoryFilter = '';

    public string $statusFilter = 'active';

    public string $cancelReason = '';

    public function mount(): void
    {
        $this->resetForm();
        $edit = request()->query('edit');
        if (is_string($edit) && $edit !== '' && ctype_digit($edit)) {
            $this->edit((int) $edit);
        }
    }

    public function updatedSearch(): void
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

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->token = (string) str()->uuid();
        $this->form = ['transaction_at' => '', 'category_id' => '', 'title' => '', 'amount' => '',
            'source_account_id' => '', 'description' => '', 'reason' => ''];
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $this->checkAccess();
        $transaction = Transaction::query()->with('expenseAllocations')->where('type', 'expense')->findOrFail($id);
        abort_unless($transaction->status === 'active', 403);
        if ($transaction->expenseAllocations->isNotEmpty()) {
            $this->resetForm();
            $this->detailId = $id;
            session()->flash('status', 'Pengeluaran gabungan lama hanya dapat dilihat atau dibatalkan.');

            return;
        }
        $this->editingId = $id;
        $this->detailId = $id;
        $this->form = [
            'transaction_at' => $transaction->transaction_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'category_id' => (string) $transaction->category_id,
            'title' => $transaction->title, 'amount' => $transaction->amount,
            'source_account_id' => (string) $transaction->source_account_id,
            'description' => $transaction->description ?? '', 'reason' => '',
        ];
        $this->resetValidation();
    }

    public function detail(int $id): void
    {
        $this->checkAccess();
        Transaction::query()->where('type', 'expense')->findOrFail($id);
        $this->detailId = $id;
    }

    public function save(TransactionService $service): void
    {
        $this->checkAccess();
        try {
            $transaction = $service->saveExpense($this->form + ['token' => $this->token], Auth::id(), $this->editingId);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError('form.'.$field, $messages[0]);
            }

            return;
        }
        $this->detailId = $transaction->id;
        $this->resetForm();
        session()->flash('status', 'Pengeluaran tersimpan.');
    }

    public function cancel(TransactionService $service): void
    {
        $this->checkAccess();
        abort_unless($this->detailId !== null, 404);
        try {
            $service->cancelExpense($this->detailId, $this->cancelReason, Auth::id());
        } catch (ValidationException $exception) {
            $this->addError('cancelReason', collect($exception->errors())->flatten()->first());

            return;
        }
        $this->cancelReason = '';
        $this->resetForm();
        session()->flash('status', 'Pengeluaran dibatalkan.');
    }

    private function checkAccess(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_active, 403);
    }

    public function render(TransactionService $service)
    {
        $this->checkAccess();
        $query = $service->filteredQuery('expense', ['search' => $this->search, 'from' => $this->from,
            'until' => $this->until, 'category' => $this->categoryFilter, 'status' => $this->statusFilter]);
        $total = $service->activeTotal($query);
        $rows = $query->with(['category', 'sourceAccount', 'expenseAllocations.fundAccount'])
            ->orderByDesc('transaction_at')->orderByDesc('id')->paginate(10);
        $categories = TransactionCategory::query()->where('type', 'expense')->orderBy('name')->get();
        $codes = ['EX-03', 'EX-04', 'EX-05'];
        $formCategories = $categories->filter(fn ($category) => in_array($category->code, $codes, true)
            || $this->editingId && $category->id === (int) $this->form['category_id'])
            ->sortBy(fn ($category) => array_search($category->code, $codes, true) ?: 0);
        $accounts = FundAccount::query()->where('is_active', true)
            ->whereIn('name', ['Kas Tunai Masjid', 'Rekening Masjid'])->whereIn('type', ['cash', 'bank'])
            ->get()->sortBy(fn ($account) => $account->type === 'cash' ? 0 : 1);
        $detail = $this->detailId ? Transaction::query()->with(['category', 'sourceAccount', 'paymentMethod', 'expenseAllocations.fundAccount'])
            ->where('type', 'expense')->find($this->detailId) : null;

        return view('livewire.expense-manager', compact('rows', 'categories', 'formCategories', 'accounts', 'detail', 'total'))
            ->layout('layouts.admin', ['title' => 'Pengeluaran']);
    }
}
