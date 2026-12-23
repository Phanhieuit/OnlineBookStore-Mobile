<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        [$start, $end, $period] = $this->analyticsService->resolveDateRange(
            $request->input('period'),
            $request->input('start_date'),
            $request->input('end_date')
        );

        $data = $this->analyticsService->getDashboardData($start, $end);

        return view('admin.dashboard.index', [
            'data' => $data,
            'period' => $period,
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
        ]);
    }
}
