<?php

namespace App\Http\Controllers;

use App\Queries\MonthlyReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $month = $request->validate(['month' => ['nullable', 'date_format:Y-m']])['month'] ?? now()->format('Y-m');

        return Inertia::render('reports/Show', ['report' => MonthlyReport::for($month)]);
    }
}
