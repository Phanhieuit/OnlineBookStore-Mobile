<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        [$start, $end, $filterType, $filterValue] = $this->resolveFilter($request);

        $report = $this->analyticsService->getReportData($start, $end);

        return view('admin.reports.index', [
            'report' => $report,
            'filterType' => $filterType,
            'filterValue' => $filterValue,
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$start, $end] = $this->resolveFilter($request);
        $report = $this->analyticsService->getReportData($start, $end);

        $filename = 'bao-cao-onlinebookstore-' . $start->format('Ymd') . '-' . $end->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($report, $start, $end) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility with Vietnamese characters
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['BAO CAO THONG KE ONLINEBOOKSTORE']);
            fputcsv($handle, ['Tu ngay', $start->format('d/m/Y'), 'Den ngay', $end->format('d/m/Y')]);
            fputcsv($handle, []);

            fputcsv($handle, ['TONG QUAN']);
            fputcsv($handle, ['Tong doanh thu (VND)', $report['summary']['total_revenue']]);
            fputcsv($handle, ['Tong don hang', $report['summary']['total_orders']]);
            fputcsv($handle, ['Don hoan thanh', $report['summary']['completed_orders']]);
            fputcsv($handle, ['Don da huy', $report['summary']['cancelled_orders']]);
            fputcsv($handle, ['So sach ban ra', $report['summary']['total_books_sold']]);
            fputcsv($handle, []);

            fputcsv($handle, ['TOP SACH BAN CHAY']);
            fputcsv($handle, ['Ma sach', 'Ten sach', 'Danh muc', 'So luong ban', 'Doanh thu (VND)', 'Ton kho']);
            foreach ($report['top_books'] as $book) {
                fputcsv($handle, [
                    $book->code,
                    $book->title,
                    $book->category_name,
                    $book->total_sold,
                    $book->revenue,
                    $book->stock_quantity,
                ]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['TOP KHACH HANG MUA NHIEU']);
            fputcsv($handle, ['Khach hang', 'Email', 'So dien thoai', 'So don hoan thanh', 'Tong chi tieu (VND)']);
            foreach ($report['top_customers'] as $customer) {
                fputcsv($handle, [
                    $customer->name,
                    $customer->email,
                    $customer->phone,
                    $customer->orders_count,
                    $customer->total_spent,
                ]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['THONG KE TON KHO HIEN TAI']);
            fputcsv($handle, ['Tong dau sach', $report['inventory_summary']['total_titles']]);
            fputcsv($handle, ['Tong so cuon ton', $report['inventory_summary']['total_units']]);
            fputcsv($handle, ['Gia tri von ton kho (VND)', $report['inventory_summary']['inventory_cost_value']]);
            fputcsv($handle, ['Gia tri ban le du kien (VND)', $report['inventory_summary']['inventory_retail_value']]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveFilter(Request $request): array
    {
        $filterType = $request->input('filter_type', 'month');

        if ($filterType === 'day') {
            $day = $request->input('date', now()->toDateString());
            $c = Carbon::parse($day);

            return [$c->copy()->startOfDay(), $c->copy()->endOfDay(), 'day', $day];
        }

        if ($filterType === 'year') {
            $year = (int) $request->input('year', now()->year);
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = Carbon::create($year, 12, 31)->endOfDay();

            return [$start, $end, 'year', (string) $year];
        }

        if ($filterType === 'custom') {
            $start = $request->filled('start_date')
                ? Carbon::parse($request->input('start_date'))->startOfDay()
                : now()->subMonths(5)->startOfMonth();
            $end = $request->filled('end_date')
                ? Carbon::parse($request->input('end_date'))->endOfDay()
                : now()->endOfDay();

            return [$start, $end, 'custom', ''];
        }

        // Default: month (YYYY-MM)
        $month = $request->input('month', now()->format('Y-m'));
        $c = Carbon::createFromFormat('Y-m', $month) ?: now();

        return [$c->copy()->startOfMonth(), $c->copy()->endOfMonth(), 'month', $month];
    }
}
