<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\DailyReportDetail;
use App\Models\ClientMonthlyUnitPrice;
use App\Models\SiteMonthlyUnitPrice;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonthlySalesRecalculationController extends Controller
{
    /**
     * 月別売上の再計算画面
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');

        $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $priceMonth = $startDate->toDateString();

        // 対象年月の日報を取得
        $reports = DailyReport::with([
            'site.client',
            'details.workType',
        ])
            ->whereBetween('work_date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->orderBy('work_date')
            ->get();

        $reportCount = $reports->count();

        $siteCount = $reports->pluck('site_id')->unique()->count();

        $detailCount = $reports->sum(function ($report) {
            return $report->details->count();
        });

        // 現場ごとの集計
        $siteSummaries = $reports
            ->groupBy('site_id')
            ->map(function ($siteReports) {
                return [
                    'site_name' => $siteReports->first()->site->name ?? '現場未登録',
                    'report_count' => $siteReports->count(),
                    'detail_count' => $siteReports->sum(function ($report) {
                        return $report->details->count();
                    }),
                ];
            })
            ->values();

        // 再計算前・再計算後の売上合計
        $beforeSales = 0;
        $afterSales = 0;

        foreach ($reports as $report) {
            $site = $report->site;
            $client = $site?->client;

            if (!$site || !$client) {
                continue;
            }

            foreach ($report->details as $detail) {
                $workType = $detail->workType;

                if (!$workType) {
                    continue;
                }

                $beforeSales += (float) ($detail->sales ?? 0);

                $unitPrice = $this->getUnitPrice(
                    $site,
                    $client,
                    $workType->id,
                    $workType->name,
                    $priceMonth
                );

                $manHours = (float) $detail->man_hours;
                $overtimeHours = (float) ($detail->overtime_hours ?? 0);

                $afterSales += $this->calculateSales(
                    $unitPrice,
                    $manHours,
                    $overtimeHours
                );
            }
        }

        $salesDifference = $afterSales - $beforeSales;

        return view('monthly-sales-recalculation.index', compact(
            'month',
            'reportCount',
            'siteCount',
            'detailCount',
            'siteSummaries',
            'beforeSales',
            'afterSales',
            'salesDifference'
        ));
    }

    /**
     * 指定年月の日報売上と下書き請求書を一括再計算
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);

        $month = $validated['month'];

        $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $priceMonth = $startDate->toDateString();

        $updatedCount = 0;
        $updatedInvoiceCount = 0;

        DB::transaction(function () use (
            $startDate,
            $endDate,
            $priceMonth,
            &$updatedCount,
            &$updatedInvoiceCount
        ) {
            /*
             * 1. 日報売上を再計算
             */
            DailyReport::with([
                'site.client',
                'details.workType',
            ])
                ->whereBetween('work_date', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->chunkById(100, function ($reports) use (
                    $priceMonth,
                    &$updatedCount
                ) {
                    foreach ($reports as $report) {
                        $site = $report->site;
                        $client = $site?->client;

                        if (!$site || !$client) {
                            continue;
                        }

                        foreach ($report->details as $detail) {
                            $workType = $detail->workType;

                            if (!$workType) {
                                continue;
                            }

                            $unitPrice = $this->getUnitPrice(
                                $site,
                                $client,
                                $workType->id,
                                $workType->name,
                                $priceMonth
                            );

                            $manHours = (float) $detail->man_hours;
                            $overtimeHours = (float) ($detail->overtime_hours ?? 0);

                            $sales = $this->calculateSales(
                                $unitPrice,
                                $manHours,
                                $overtimeHours
                            );

                            DailyReportDetail::whereKey($detail->id)
                                ->update([
                                    'sales' => $sales,
                                ]);

                            $updatedCount++;
                        }
                    }
                });

            /*
             * 2. 対象月の日報明細を集計
             */

            // 現場・作業種別ごとの売上
            $salesBySiteAndWorkType = DB::table('daily_report_details')
                ->join(
                    'daily_reports',
                    'daily_report_details.daily_report_id',
                    '=',
                    'daily_reports.id'
                )
                ->whereBetween('daily_reports.work_date', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->select(
                    'daily_reports.site_id',
                    'daily_report_details.work_type_id'
                )
                ->selectRaw('SUM(daily_report_details.sales) as total')
                ->groupBy(
                    'daily_reports.site_id',
                    'daily_report_details.work_type_id'
                )
                ->get()
                ->keyBy(function ($row) {
                    return $row->site_id . '_' . $row->work_type_id;
                });
            // 現場ごとの全作業種別の売上合計（常用のまとめ明細用）
            $salesBySite = DB::table('daily_report_details')
                ->join(
                    'daily_reports',
                    'daily_report_details.daily_report_id',
                    '=',
                    'daily_reports.id'
                )
                ->whereBetween('daily_reports.work_date', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->select('daily_reports.site_id')
                ->selectRaw('SUM(daily_report_details.sales) as total')
                ->groupBy('daily_reports.site_id')
                ->get()
                ->keyBy('site_id');
            // 現場ごとの各種費用
            $costsBySite = DB::table('daily_report_details')
                ->join(
                    'daily_reports',
                    'daily_report_details.daily_report_id',
                    '=',
                    'daily_reports.id'
                )
                ->whereBetween('daily_reports.work_date', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->select('daily_reports.site_id')
                ->selectRaw('SUM(daily_report_details.transportation_cost) as transportation_total')
                ->selectRaw('SUM(daily_report_details.expressway_cost) as expressway_total')
                ->selectRaw('SUM(daily_report_details.parking_cost) as parking_total')
                ->groupBy('daily_reports.site_id')
                ->get()
                ->keyBy('site_id');

            /*
             * 3. 対象月の下書き請求書だけ取得
             *
             * invoice_month は請求対象月。
             * invoice_date からは判定しない。
             */
            $invoices = Invoice::with('details')
                ->where('status', 'draft')
                ->whereBetween('invoice_month', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->get();

            foreach ($invoices as $invoice) {

                // 同じ現場・作業種別の重複更新を防止
                $processedRows = [];

                foreach ($invoice->details as $detail) {

                    $siteId = $detail->site_id;

                    if (!$siteId) {
                        continue;
                    }

                    $newUnitPrice = null;

                    /*
                     * 作業売上
                     *
                     * source_type = site
                     * work_type_id がある明細だけ対象
                     *
                     * 契約金額の明細は work_type_id がないため対象外
                     */
                    /*
 * 常用：全作業種別をまとめた明細
 */
                    if ($detail->source_type === 'site_all') {
                        $key = 'site_all_' . $siteId;

                        if (isset($processedRows[$key])) {
                            $detail->unit_price = 0;
                            $detail->amount = 0;
                            $detail->save();

                            continue;
                        }

                        $processedRows[$key] = true;

                        $aggregate = $salesBySite->get($siteId);

                        $newUnitPrice = (float) ($aggregate->total ?? 0);
                    }

                    elseif (
                        $detail->source_type === 'site'
                        && $detail->work_type_id !== null
                    ) {
                        $key = 'sales_' . $siteId . '_' . $detail->work_type_id;

                        if (isset($processedRows[$key])) {
                            // 重複明細への二重計上を防ぐ
                            $detail->unit_price = 0;
                            $detail->amount = 0;
                            $detail->save();

                            continue;
                        }

                        $processedRows[$key] = true;

                        $aggregate = $salesBySiteAndWorkType->get(
                            $siteId . '_' . $detail->work_type_id
                        );

                        $newUnitPrice = (float) ($aggregate->total ?? 0);
                    }

                    /*
                     * 交通費
                     */ elseif ($detail->source_type === 'transportation') {
                        $key = 'transportation_' . $siteId;

                        if (isset($processedRows[$key])) {
                            $detail->unit_price = 0;
                            $detail->amount = 0;
                            $detail->save();

                            continue;
                        }

                        $processedRows[$key] = true;

                        $cost = $costsBySite->get($siteId);
                        $newUnitPrice = (float) ($cost->transportation_total ?? 0);
                    }

                    /*
                     * 高速代
                     */ elseif ($detail->source_type === 'expressway') {
                        $key = 'expressway_' . $siteId;

                        if (isset($processedRows[$key])) {
                            $detail->unit_price = 0;
                            $detail->amount = 0;
                            $detail->save();

                            continue;
                        }

                        $processedRows[$key] = true;

                        $cost = $costsBySite->get($siteId);
                        $newUnitPrice = (float) ($cost->expressway_total ?? 0);
                    }

                    /*
                     * 駐車場代
                     */ elseif ($detail->source_type === 'parking') {
                        $key = 'parking_' . $siteId;

                        if (isset($processedRows[$key])) {
                            $detail->unit_price = 0;
                            $detail->amount = 0;
                            $detail->save();

                            continue;
                        }

                        $processedRows[$key] = true;

                        $cost = $costsBySite->get($siteId);
                        $newUnitPrice = (float) ($cost->parking_total ?? 0);
                    }

                    // 手入力・契約金額・その他の明細は変更しない
                    if ($newUnitPrice === null) {
                        continue;
                    }

                    $quantity = (float) $detail->quantity;

                    $detail->unit_price = $newUnitPrice;
                    $detail->amount = (int) round($quantity * $newUnitPrice);
                    $detail->save();
                }

                /*
                 * 4. 請求書の小計・消費税・合計を再計算
                 */
                $invoice->load('details');

                $taxableTotal = 0;
                $exemptTotal = 0;

                foreach ($invoice->details as $detail) {
                    $amount = (int) round((float) $detail->amount);

                    if ($detail->tax_type === 'taxable') {
                        $taxableTotal += $amount;
                    } elseif ($detail->tax_type === 'exempt') {
                        $exemptTotal += $amount;
                    }
                }

                $subtotal = $taxableTotal + $exemptTotal;
                $tax = (int) floor($taxableTotal * 0.10);
                $total = $subtotal + $tax;

                $invoice->update([
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'total' => $total,
                ]);

                $updatedInvoiceCount++;
            }
        });

        return redirect()
            ->route('monthly-sales-recalculation.index', [
                'month' => $month,
            ])
            ->with(
                'success',
                "{$month} の日報売上を {$updatedCount} 件、下書き請求書を {$updatedInvoiceCount} 件再計算しました。"
            );
    }

    /**
     * 単価を取得する
     *
     * 優先順位：
     * 1. 現場別月別単価
     * 2. 取引先別月別単価
     * 3. 取引先の基本単価
     */
    private function getUnitPrice(
        $site,
        $client,
        int $workTypeId,
        string $workTypeName,
        string $priceMonth
    ): int {
        $sitePrice = SiteMonthlyUnitPrice::where('site_id', $site->id)
            ->where('work_type_id', $workTypeId)
            ->whereDate('price_month', $priceMonth)
            ->value('unit_price');

        if ($sitePrice !== null) {
            return (int) $sitePrice;
        }

        $clientPrice = ClientMonthlyUnitPrice::where('client_id', $client->id)
            ->where('work_type_id', $workTypeId)
            ->whereDate('price_month', $priceMonth)
            ->value('unit_price');

        if ($clientPrice !== null) {
            return (int) $clientPrice;
        }

        $basePriceColumn = match ($workTypeName) {
            '解体工' => 'demolition_unit_price',
            '重機' => 'heavy_equipment_unit_price',
            '重機2' => 'heavy_equipment2_unit_price',
            'はつり' => 'chipping_unit_price',
            '石綿' => 'asbestos_unit_price',
            'トラック' => 'truck_unit_price',
            'ユニック' => 'unic_unit_price',
            default => null,
        };

        if (!$basePriceColumn) {
            return 0;
        }

        return (int) ($client->{$basePriceColumn} ?? 0);
    }

    /**
     * 売上計算
     */
    private function calculateSales(
        float $unitPrice,
        float $manHours,
        float $overtimeHours
    ): float {
        $sales = $unitPrice * $manHours;
        $sales += ($unitPrice / 8) * 1.25 * $overtimeHours;

        return $sales;
    }
}
