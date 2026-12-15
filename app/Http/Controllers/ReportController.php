<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodFilterRequest;
use App\Queries\PeriodReport;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(PeriodFilterRequest $request): Response
    {
        return Inertia::render('reports/Show', ['report' => PeriodReport::for($request->period())]);
    }
}
