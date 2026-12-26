<?php

namespace App\Http\Controllers;

use App\Models\FundAccount;
use App\Models\PaymentMethod;
use App\Models\TransactionCategory;
use App\Services\HistoricalImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class HistoricalImportController extends Controller
{
    public function index()
    {
        return $this->page();
    }

    public function template(string $mode, HistoricalImportService $service)
    {
        abort_unless(in_array($mode, ['transactions', 'differences'], true), 404);

        return response($service->template($mode), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-'.$mode.'.csv"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Request $request, HistoricalImportService $service)
    {
        $data = $request->validate(['mode' => ['required', 'in:transactions,differences'],
            'file' => ['required', 'file', 'max:2048']]);
        $this->assertSchema($data['mode']);
        $preview = $service->preview($data['file'], $data['mode'], $request->user()->id);
        $request->session()->put('historical_import_preview', [
            'mode' => $data['mode'], 'digest' => $preview['digest'],
            'user_id' => $request->user()->id, 'expires_at' => now()->addMinutes(15)->getTimestamp(),
        ]);

        return $this->page($preview);
    }

    public function commit(Request $request, HistoricalImportService $service)
    {
        $data = $request->validate(['mode' => ['required', 'in:transactions,differences'],
            'file' => ['required', 'file', 'max:2048'], 'confirmation' => ['required', 'in:IMPOR DATA']]);
        $this->assertSchema($data['mode']);
        $approved = $request->session()->get('historical_import_preview');
        if (! is_array($approved) || $approved['user_id'] !== $request->user()->id
            || $approved['mode'] !== $data['mode'] || $approved['expires_at'] < now()->getTimestamp()) {
            throw ValidationException::withMessages(['file' => 'Pratinjau sudah kedaluwarsa. Periksa ulang file sebelum impor.']);
        }
        $preview = $service->preview($data['file'], $data['mode'], $request->user()->id);
        if (! hash_equals($approved['digest'], $preview['digest'])) {
            throw ValidationException::withMessages(['file' => 'File berbeda dari pratinjau. Periksa ulang sebelum impor.']);
        }
        $result = $service->commit($preview, $request->user()->id);
        $request->session()->forget('historical_import_preview');

        return redirect()->route('imports.index')->with('status', 'Impor selesai: '.$result['inserted'].' baru, '.$result['skipped'].' duplikat dilewati.');
    }

    private function page(?array $preview = null)
    {
        return view('imports.index', ['preview' => $preview,
            'legacyReady' => Schema::hasTable('legacy_reconciliations'),
            'categories' => TransactionCategory::query()->where('is_active', true)->whereNotIn('code', ['IN-03', 'IN-04'])->orderBy('code')->get(),
            'accounts' => FundAccount::query()->where('is_active', true)->whereIn('type', ['cash', 'bank'])->orderBy('id')->get(),
            'methods' => PaymentMethod::query()->where('is_active', true)->where('name', '!=', 'QRIS')->orderBy('id')->get(),
        ]);
    }

    private function assertSchema(string $mode): void
    {
        if ($mode === 'differences' && ! Schema::hasTable('legacy_reconciliations')) {
            throw ValidationException::withMessages(['mode' => 'Migration riwayat historis belum diterapkan.']);
        }
    }
}
