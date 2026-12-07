<?php

namespace App\Http\Controllers;

use App\Models\DailyReportDetail;
use App\Models\Employee;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\EmployeeAllowance;
use App\Services\Pdf\AttendancePdfService;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        /**
         * 社員一覧
         */
        $employees = Employee::orderBy('name')->get();

        /**
         * 選択社員
         */
        $employeeId = $request->employee_id;

        /**
         * 月
         */
        $month = $request->month
            ? Carbon::parse($request->month . '-01')
            : now();

        $start = $month->copy()->startOfMonth();

        $end = $month->copy()->endOfMonth();

        /**
         * 明細
         */
        $details = collect();

        /**
         * 合計
         */
        $totalManHours = 0;

        $totalOvertime = 0;

        $totalTransportation = 0;

        $totalExpressway = 0;

        $totalParking = 0;

        $totalWorkAllowance = 0;

        $fixedAllowances = collect();

        $fixedAllowanceTotal = 0;

        if ($employeeId) {

            $details = DailyReportDetail::with([
                'dailyReport.site.client',
                'workType',
                'employee',
            ])
                ->where('employee_id', $employeeId)
                ->whereHas('dailyReport', function ($query) use ($start, $end) {

                    $query->whereBetween(
                        'work_date',
                        [$start, $end]
                    );
                })
                ->join(
                    'daily_reports',
                    'daily_reports.id',
                    '=',
                    'daily_report_details.daily_report_id'
                )
                ->orderBy('daily_reports.work_date')
                ->select('daily_report_details.*')
                ->get();

            $fixedAllowances = EmployeeAllowance::with('allowance')
                ->where('employee_id', $employeeId)
                ->whereNull('end_date')
                ->whereHas('allowance', function ($query) {

                    $query->where('type', 'fixed');
                })
                ->get();

            $fixedAllowanceTotal =
                $fixedAllowances->sum('amount');

            $totalManHours = $details->sum('man_hours');

            $totalOvertime = $details->sum('overtime_hours');

            $totalTransportation =
                $details->sum('transportation_cost');

            $totalExpressway =
                $details->sum('expressway_cost');

            $totalParking =
                $details->sum('parking_cost');

            $totalWorkAllowance =
                $details->sum('work_allowance');
        }

        // 月初から月末までの日付行を作成
        $dailyRows = $this->buildDailyRows($details, $start, $end);

        return view('attendance.index', compact(
            'employees',
            'employeeId',
            'month',
            'details',
            'dailyRows',
            'totalManHours',
            'totalOvertime',
            'totalTransportation',
            'totalExpressway',
            'totalParking',
            'totalWorkAllowance',
            'fixedAllowances',
            'fixedAllowanceTotal',
        ));
    }

    public function pdf(
        Request $request,
        AttendancePdfService $pdf
    ) {
        return $pdf->preview(
            $this->getPdfData($request)
        );
    }

    public function downloadPdf(
        Request $request,
        AttendancePdfService $pdf
    ) {
        return $pdf->downloadPdf(
            $this->getPdfData($request)
        );
    }

    private function getPdfData(Request $request): array
    {
        $employeeId = $request->employee_id;

        $month = $request->month
            ? Carbon::parse($request->month . '-01')
            : now();

        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $details = collect();

        $totalManHours = 0;
        $totalOvertime = 0;
        $totalTransportation = 0;
        $totalExpressway = 0;
        $totalParking = 0;
        $totalWorkAllowance = 0;

        $fixedAllowances = collect();
        $fixedAllowanceTotal = 0;

        $employee = null;

        $today = now();

        if ($employeeId) {

            $employee = Employee::findOrFail($employeeId);

            $details = DailyReportDetail::with([
                'dailyReport.site.client',
                'workType',
                'employee',
            ])
                ->where('employee_id', $employeeId)
                ->whereHas('dailyReport', function ($query) use ($start, $end) {
                    $query->whereBetween('work_date', [$start, $end]);
                })
                ->join(
                    'daily_reports',
                    'daily_reports.id',
                    '=',
                    'daily_report_details.daily_report_id'
                )
                ->orderBy('daily_reports.work_date')
                ->select('daily_report_details.*')
                ->get();

            $fixedAllowances = EmployeeAllowance::with('allowance')
                ->where('employee_id', $employeeId)
                ->whereNull('end_date')
                ->whereHas('allowance', function ($query) {
                    $query->where('type', 'fixed');
                })
                ->get();

            $fixedAllowanceTotal = $fixedAllowances->sum('amount');

            $totalManHours = $details->sum('man_hours');
            $totalOvertime = $details->sum('overtime_hours');
            $totalTransportation = $details->sum('transportation_cost');
            $totalExpressway = $details->sum('expressway_cost');
            $totalParking = $details->sum('parking_cost');
            $totalWorkAllowance = $details->sum('work_allowance');
        }

        // 月初から月末までの日付行を作成
        $dailyRows = $this->buildDailyRows($details, $start, $end);

        return compact(
            'employee',
            'month',
            'today',
            'details',
            'dailyRows',
            'totalManHours',
            'totalOvertime',
            'totalTransportation',
            'totalExpressway',
            'totalParking',
            'totalWorkAllowance',
            'fixedAllowances',
            'fixedAllowanceTotal'
        );
    }

    /**
     * 月間の日付行を作成
     */
    private function buildDailyRows($details, Carbon $start, Carbon $end): array
    {
        $groupedDetails = $details->groupBy(function ($detail) {
            return $detail->dailyReport->work_date->format('Y-m-d');
        });

        $rows = [];

        for (
            $date = $start->copy();
            $date->lte($end);
            $date->addDay()
        ) {
            $dateKey = $date->format('Y-m-d');

            $dayDetails = $groupedDetails->get($dateKey, collect());

            if ($dayDetails->isEmpty()) {
                $rows[] = [
                    'date' => $date->copy(),
                    'detail' => null,
                ];

                continue;
            }

            foreach ($dayDetails as $detail) {
                $rows[] = [
                    'date' => $date->copy(),
                    'detail' => $detail,
                ];
            }
        }

        return $rows;
    }
}
