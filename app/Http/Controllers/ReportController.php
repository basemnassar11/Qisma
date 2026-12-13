<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonthFilterRequest;
use App\Queries\PeriodReport;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(MonthFilterRequest $request): Response
    {
        return Inertia::render('reports/Show', ['report' => PeriodReport::for($request->month())]);
    }
}
