<?php

namespace App\Livewire;

use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\TransactionService;
use Carbon\CarbonImmutable;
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
        $this->form = [
            'transaction_at' => '', 'category_id' => '', 'destination_account_id' => '',
            'payment_method_id' => '', 'title' => '', 'amount' => '', 'description' => '', 'reason' => '',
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
            'payment_method_id' => (string) $transaction->payment_method_id,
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
            $transaction = $service->saveIncome($this->form + ['token' => $this->token], Auth::id(), $this->editingId);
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

    public function render()
    {
        $this->checkAccess();
        $query = Transaction::query()->where('type', 'income');
        if ($this->search !== '') {
            $needle = addcslashes(trim($this->search), '%_\\');
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$needle.'%')
                ->orWhere('transaction_code', 'like', '%'.$needle.'%'));
        }
        if (in_array($this->statusFilter, ['active', 'cancelled'], true)) {
            $query->where('status', $this->statusFilter);
        }
        if (ctype_digit($this->categoryFilter) && $this->categoryFilter !== '') {
            $query->where('category_id', (int) $this->categoryFilter);
        }
        foreach (['from' => '>=', 'until' => '<'] as $field => $operator) {
            $date = $this->{$field};
            if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date)) {
                try {
                    $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Jakarta');
                    if ($day && $day->format('Y-m-d') === $date) {
                        $boundary = $field === 'until' ? $day->addDay() : $day;
                        $query->where('transaction_at', $operator, $boundary->utc()->format('Y-m-d H:i:s'));
                    }
                } catch (\Throwable) {
                    // An incomplete filter is ignored while the user types.
                }
            }
        }
        $total = '0.00';
        foreach ((clone $query)->where('status', 'active')->select('amount')->cursor() as $transaction) {
            $total = bcadd($total, $transaction->amount, 2);
        }
        $rows = $query->with(['category', 'destinationAccount', 'paymentMethod'])
            ->orderByDesc('transaction_at')->orderByDesc('id')->paginate(10);
        $categories = TransactionCategory::query()->where('type', 'income')->orderBy('name')->get();
        $accounts = FundAccount::query()->where('is_active', true)->whereIn('type', ['cash', 'bank'])->orderBy('name')->get();
        $methods = PaymentMethod::query()->where('is_active', true)->whereRaw('UPPER(name) <> ?', ['QRIS'])->orderBy('name')->get();
        $detail = $this->detailId ? Transaction::query()->with(['category', 'destinationAccount', 'paymentMethod'])->where('type', 'income')->find($this->detailId) : null;

        return view('livewire.income-manager', compact('rows', 'categories', 'accounts', 'methods', 'detail', 'total'))
            ->layout('layouts.admin', ['title' => 'Pemasukan']);
    }
}
