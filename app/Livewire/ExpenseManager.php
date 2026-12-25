<?php

namespace App\Livewire;

use App\Models\FundAccount;
use App\Models\PaymentMethod;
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

    public function updatedFormFundingMode(): void
    {
        $this->checkAccess();
        $this->form['source_account_id'] = '';
        $this->form['payment_method_id'] = '';
        $this->form['allocations'] = $this->form['funding_mode'] === 'split'
            ? [['fund_account_id' => '', 'amount' => ''], ['fund_account_id' => '', 'amount' => '']] : [];
    }

    public function addAllocation(): void
    {
        $this->checkAccess();
        if (count($this->form['allocations'] ?? []) < 10) {
            $this->form['allocations'][] = ['fund_account_id' => '', 'amount' => ''];
        }
    }

    public function removeAllocation(int $index): void
    {
        $this->checkAccess();
        if (count($this->form['allocations'] ?? []) > 2) {
            array_splice($this->form['allocations'], $index, 1);
        }
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->token = (string) str()->uuid();
        $this->form = ['transaction_at' => '', 'category_id' => '', 'title' => '', 'amount' => '',
            'funding_mode' => 'single', 'source_account_id' => '', 'payment_method_id' => '',
            'allocations' => [], 'description' => '', 'reason' => ''];
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $this->checkAccess();
        $transaction = Transaction::query()->with('expenseAllocations')->where('type', 'expense')->findOrFail($id);
        abort_unless($transaction->status === 'active', 403);
        $this->editingId = $id;
        $this->detailId = $id;
        $split = $transaction->expenseAllocations->isNotEmpty();
        $this->form = [
            'transaction_at' => $transaction->transaction_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'category_id' => (string) $transaction->category_id,
            'title' => $transaction->title, 'amount' => $transaction->amount,
            'funding_mode' => $split ? 'split' : 'single',
            'source_account_id' => $split ? '' : (string) $transaction->source_account_id,
            'payment_method_id' => $split ? '' : (string) $transaction->payment_method_id,
            'allocations' => $split ? $transaction->expenseAllocations->map(fn ($row) => ['fund_account_id' => (string) $row->fund_account_id, 'amount' => $row->amount])->all() : [],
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
        $accounts = FundAccount::query()->where('is_active', true)->whereIn('type', ['cash', 'bank'])->orderBy('name')->get();
        $methods = PaymentMethod::query()->where('is_active', true)->whereRaw('UPPER(name) <> ?', ['QRIS'])->orderBy('name')->get();
        $detail = $this->detailId ? Transaction::query()->with(['category', 'sourceAccount', 'paymentMethod', 'expenseAllocations.fundAccount'])
            ->where('type', 'expense')->find($this->detailId) : null;

        return view('livewire.expense-manager', compact('rows', 'categories', 'accounts', 'methods', 'detail', 'total'))
            ->layout('layouts.admin', ['title' => 'Pengeluaran']);
    }
}
