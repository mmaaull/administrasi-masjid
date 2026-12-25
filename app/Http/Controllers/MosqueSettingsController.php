<?php

namespace App\Http\Controllers;

use App\Models\OpeningBalance;
use App\Models\Setting;
use App\Services\MosqueSettingsService;
use Illuminate\Http\Request;

class MosqueSettingsController extends Controller
{
    public function index()
    {
        $values = Setting::query()->whereIn('key', ['mosque_name', 'mosque_address', 'proposed_friday_boundary'])->pluck('value', 'key');
        $baseline = OpeningBalance::query()->first();

        return view('settings.index', compact('values', 'baseline'));
    }

    public function identity(Request $request, MosqueSettingsService $service)
    {
        $service->saveIdentity($request->only('mosque_name', 'mosque_address'), $request->user()->id);

        return back()->with('status', 'Identitas masjid tersimpan.');
    }

    public function cutoff(Request $request, MosqueSettingsService $service)
    {
        $service->saveCutoffProposal($request->input('time', ''), $request->user()->id);

        return back()->with('status', 'Usulan batas periode tersimpan.');
    }

    public function baseline(Request $request, MosqueSettingsService $service)
    {
        $service->setOpeningBalance($request->input('amount', ''), $request->input('effective_at', ''), $request->user()->id);

        return back()->with('status', 'Saldo awal efektif tersimpan.');
    }
}
