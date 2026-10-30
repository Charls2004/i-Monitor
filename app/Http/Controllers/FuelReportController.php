<?php

namespace App\Http\Controllers;

use App\Exports\MonthlyFuelConsumptionWorkbookExport;
use App\Services\MonthlyFuelConsumptionReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class FuelReportController extends FuelController
{
    public function index(Request $request, MonthlyFuelConsumptionReportService $reportService)
    {
        $user = $request->user();
        $report = $reportService->build($user, $request->query());
        $filters = $report['filters'];

        $managedVehicles = $user->managedFuelAssets()->get();
        $categories = $managedVehicles->pluck('fuel_service_category')->filter()->unique();

        return view('fuel.reports.index', [
            'report' => $report,
            'totals' => $report['totals'],
            'year' => $filters['year'],
            'month' => $filters['month'],
            'category' => $filters['category'],
            'type' => $filters['type'],
            'categories' => $categories,
        ]);
    }

    public function preview(Request $request, MonthlyFuelConsumptionReportService $reportService)
    {
        $report = $reportService->build($request->user(), $request->query());

        return response()->json([
            'html' => view('fuel.reports._monthly-preview', ['report' => $report])->render(),
            'totals' => $report['totals'],
            'has_uncategorized' => $report['has_uncategorized'],
        ]);
    }

    public function excel(Request $request, MonthlyFuelConsumptionReportService $reportService)
    {
        $report = $reportService->build($request->user(), $request->query());
        $baseYear = str_replace(' ', '-', $report['year_label']);
        $filename = $baseYear.'_Monthly-Fuel-Consumption';

        if ($report['filters']['category']) {
            $categoryName = Str::of($report['filters']['category'])
                ->ascii()
                ->replaceMatches('/[^A-Za-z0-9]+/', '-')
                ->trim('-');
            $filename .= '_'.$categoryName;
        }

        return Excel::download(
            new MonthlyFuelConsumptionWorkbookExport($report),
            $filename.'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

}
