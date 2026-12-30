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

class IncomeManager extends Component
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

    public function updatedFormCategoryId(): void
    {
        $code = TransactionCategory::query()->whereKey($this->form['category_id'] ?? null)->value('code');
        $types = app(TransactionService::class)->incomeAccountTypes($code);
        $accountIds = FundAccount::query()->where('is_active', true)->whereIn('type', $types)->pluck('id');
        if (! $accountIds->contains((int) ($this->form['destination_account_id'] ?? 0))) {
            $this->form['destination_account_id'] = $accountIds->count() === 1 ? (string) $accountIds->first() : '';
        }
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->token = (string) str()->uuid();
        $this->form = [
            'transaction_at' => '', 'category_id' => '', 'destination_account_id' => '',
            'title' => '', 'amount' => '', 'description' => '', 'reason' => '',
        ];
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $this->checkAccess();
        $transaction = Transaction::query()->where('type', 'income')->findOrFail($id);
        abort_unless($transaction->status === 'active', 403);
        $this->editingId = $id;
        $this->detailId = $id;
        $this->form = [
            'transaction_at' => $transaction->transaction_at->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'category_id' => (string) $transaction->category_id,
            'destination_account_id' => (string) $transaction->destination_account_id,
            'title' => $transaction->title, 'amount' => $transaction->amount,
            'description' => $transaction->description ?? '', 'reason' => '',
        ];
        $this->resetValidation();
    }

    public function detail(int $id): void
    {
        $this->checkAccess();
        Transaction::query()->where('type', 'income')->findOrFail($id);
        $this->detailId = $id;
    }

    public function save(TransactionService $service): void
    {
        $this->checkAccess();
        try {
            $input = $this->form + ['token' => $this->token];
            unset($input['payment_method_id']);
            $transaction = $service->saveIncome($input, Auth::id(), $this->editingId);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError('form.'.$field, $messages[0]);
            }

            return;
        }
        $this->detailId = $transaction->id;
        $this->resetForm();
        session()->flash('status', 'Pemasukan tersimpan.');
    }

    public function cancel(TransactionService $service): void
    {
        $this->checkAccess();
        abort_unless($this->detailId !== null, 404);
        try {
            $service->cancelIncome($this->detailId, $this->cancelReason, Auth::id());
        } catch (ValidationException $exception) {
            $this->addError('cancelReason', collect($exception->errors())->flatten()->first());

            return;
        }
        $this->cancelReason = '';
        $this->resetForm();
        session()->flash('status', 'Pemasukan dibatalkan.');
    }

    private function checkAccess(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_active, 403);
    }

    public function render(TransactionService $service)
    {
        $this->checkAccess();
        $query = $service->filteredQuery('income', ['search' => $this->search, 'from' => $this->from,
            'until' => $this->until, 'category' => $this->categoryFilter, 'status' => $this->statusFilter]);
        $total = $service->activeTotal($query);
        $rows = $query->with(['category', 'destinationAccount'])
            ->orderByDesc('transaction_at')->orderByDesc('id')->paginate(10);
        $codes = ['IN-01', 'IN-03', 'IN-02', 'IN-06'];
        $categories = TransactionCategory::query()->where('type', 'income')->whereIn('code', $codes)->get()
            ->sortBy(fn ($category) => array_search($category->code, $codes, true));
        $accounts = FundAccount::query()->where('is_active', true)->whereIn('type', ['cash', 'bank'])->orderBy('name')->get();
        $selectedCategory = $categories->firstWhere('id', (int) ($this->form['category_id'] ?? 0));
        $eligibleAccounts = $accounts->whereIn('type', $service->incomeAccountTypes($selectedCategory?->code));
        $detail = $this->detailId ? Transaction::query()->with(['category', 'destinationAccount', 'paymentMethod'])->where('type', 'income')->find($this->detailId) : null;

        return view('livewire.income-manager', compact('rows', 'categories', 'eligibleAccounts', 'selectedCategory', 'detail', 'total'))
            ->layout('layouts.admin', ['title' => 'Pemasukan']);
    }
}
