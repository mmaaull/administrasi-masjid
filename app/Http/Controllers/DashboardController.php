<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard)
    {
        $today = CarbonImmutable::now('Asia/Jakarta');
        $values = $request->validate([
            'year' => ['sometimes', 'integer', 'between:1900,2100'],
            'month' => ['sometimes', 'integer', 'between:1,12'],
        ]);
        $year = (int) ($values['year'] ?? $today->year);
        $month = (int) ($values['month'] ?? $today->month);

        return view('dashboard', ['data' => $dashboard->summary($year, $month), 'year' => $year, 'month' => $month]);
    }
}
