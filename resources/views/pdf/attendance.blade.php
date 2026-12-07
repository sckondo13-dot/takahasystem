@extends('pdf.layout')

@push('style')
<style>
    @page {
        margin: 8mm 7mm;
    }

    body {
        font-size: 7px;
        line-height: 1.1;
    }

    th {
        background-color: #D9D9D9;
        color: #222;
        font-weight: bold;
        padding: 2px 1px;
    }

    td {
        padding: 1.5px 1px;
    }

    .header {
        margin-bottom: 3px;
    }

    .company {
        font-size: 10px;
    }

    .created {
        font-size: 7px;
    }

    .title {
        font-size: 14px;
        margin: 4px 0 6px;
    }

    .info {
        margin-bottom: 4px;
    }

    .info td {
        padding: 2px 0;
    }

    .attendance-table {
        table-layout: fixed;
        font-size: 6.5px;
    }

    .attendance-table th,
    .attendance-table td {
        padding: 2px 1px;
        white-space: nowrap;
    }

    .sun {
        background-color: #555555;
        color: #FFFFFF;
    }

    .sat {
        color: #0066CC;
    }

    .footer {
        margin-top: 5px;
        width: 100%;
    }

    .footer-left {
        width: 58%;
        float: left;
    }

    .footer-right {
        width: 38%;
        float: right;
    }

    .summary-table,
    .fixed-table {
        font-size: 7px;
    }

    .summary-table th,
    .summary-table td,
    .fixed-table th,
    .fixed-table td {
        padding: 2px 3px;
    }

    .fixed-area {
        margin-top: 4px;
    }

    .stamp-area {
        margin-top: 0;
    }

    .stamp-table {
        width: 100%;
        table-layout: fixed;
    }

    .stamp-table th {
        padding: 3px 1px;
    }

    .stamp-table td {
        height: 35px;
    }

    .clear {
        clear: both;
    }
</style>
@endpush

@section('content')

<div class="header">

    <div class="company">
        髙橋興業
    </div>

    <div class="created">
        作成日：{{ now()->format('Y/m/d') }}
    </div>

    <div class="clear"></div>

</div>

<div class="title">
    個　人　出　勤　簿
</div>

<table class="info">

    <tr>
        <td width="50%">
            <b>氏名：</b>
            {{ $employee->real_name ?: $employee->name }}
        </td>

        <td width="50%" class="right">
            <b>対象月：</b>
            {{ $month->format('Y年m月') }}
        </td>
    </tr>

</table>

{{-- 出勤簿 --}}
<table class="attendance-table">

    <thead>
        <tr>
            <th width="10%">日付</th>
            <th width="18%">現場</th>
            <th width="9%">作業</th>
            <th width="7%">出勤</th>
            <th width="7%">退勤</th>
            <th width="6%">休憩</th>
            <th width="6%">人工</th>
            <th width="6%">残業</th>
            <th width="8%">交通費</th>
            <th width="8%">高速代</th>
            <th width="8%">駐車場</th>
            <th width="7%">手当</th>
        </tr>
    </thead>

    <tbody>

        @foreach($dailyRows as $row)

        @php
        $date = $row['date'];
        $detail = $row['detail'];
        $week = $date->dayOfWeek;

        $weekName = ['日','月','火','水','木','金','土'][$week];

        if ($week === 0) {
        $rowStyle = 'background-color: #555555; color: #FFFFFF;';
        } elseif ($week === 6) {
        $rowStyle = 'background-color: #FFFFFF; color: #0066CC;';
        } else {
        $rowStyle = $loop->even
        ? 'background-color: #F2F2F2;'
        : 'background-color: #FFFFFF;';
        }
        @endphp

        <tr style="{{ $rowStyle }}">

            <td class="center">
                {{ $date->format('m/d') }}（{{ $weekName }}）
            </td>

            <td class="left">
                {{ $detail?->dailyReport?->site?->name ?? '' }}
            </td>

            <td class="center">
                {{ $detail?->workType?->name ?? '' }}
            </td>

            <td class="center">
                {{ $detail?->start_time_formatted ?? '' }}
            </td>

            <td class="center">
                {{ $detail?->end_time_formatted ?? '' }}
            </td>

            <td class="center">
                {{ $detail ? $detail->break_hours_formatted . 'h' : '' }}
            </td>

            <td class="center">
                {{ $detail ? number_format($detail->man_hours, 1) : '' }}
            </td>

            <td class="center">
                {{ $detail ? number_format($detail->overtime_hours, 1) : '' }}
            </td>

            <td class="right">
                {{ $detail ? number_format($detail->transportation_cost) : '' }}
            </td>

            <td class="right">
                {{ $detail ? number_format($detail->expressway_cost) : '' }}
            </td>

            <td class="right">
                {{ $detail ? number_format($detail->parking_cost) : '' }}
            </td>

            <td class="right">
                {{ $detail ? number_format($detail->work_allowance) : '' }}
            </td>

        </tr>

        @endforeach

    </tbody>

</table>

{{-- 月間集計・印鑑欄 --}}
<div class="footer">

    <div class="footer-left">

        <table class="summary-table">

            <thead>
                <tr>
                    <th colspan="2">
                        月間集計
                    </th>
                </tr>
            </thead>

            <tbody>

                <tr>
                    <td class="left">人工合計</td>
                    <td class="right">
                        {{ number_format($totalManHours, 1) }}
                    </td>
                </tr>

                <tr>
                    <td class="left">残業合計</td>
                    <td class="right">
                        {{ number_format($totalOvertime, 1) }} h
                    </td>
                </tr>

                <tr>
                    <td class="left">交通費</td>
                    <td class="right">
                        {{ number_format($totalTransportation) }}
                    </td>
                </tr>

                <tr>
                    <td class="left">高速代</td>
                    <td class="right">
                        {{ number_format($totalExpressway) }}
                    </td>
                </tr>

                <tr>
                    <td class="left">駐車場代</td>
                    <td class="right">
                        {{ number_format($totalParking) }}
                    </td>
                </tr>

                <tr>
                    <td class="left">作業手当</td>
                    <td class="right">
                        {{ number_format($totalWorkAllowance) }}
                    </td>
                </tr>

                <tr style="font-weight:bold;">
                    <td class="left">各種手当合計</td>
                    <td class="right">
                        {{ number_format(
                            $totalTransportation
                            + $totalExpressway
                            + $totalParking
                            + $totalWorkAllowance
                            + $fixedAllowanceTotal
                        ) }}
                    </td>
                </tr>

            </tbody>

        </table>

        {{-- 固定手当 --}}
        @if($fixedAllowances->count())

        <div class="fixed-area">

            <table class="fixed-table">

                <thead>
                    <tr>
                        <th colspan="2">固定手当</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($fixedAllowances as $allowance)

                    <tr style="background-color: {{ $loop->even ? '#F2F2F2' : '#FFFFFF' }};">

                        <td class="left">
                            {{ $allowance->allowance_name }}
                        </td>

                        <td class="right">
                            {{ number_format($allowance->amount) }}
                        </td>

                    </tr>

                    @endforeach

                    <tr style="font-weight:bold;">
                        <td>合計</td>
                        <td class="right">
                            {{ number_format($fixedAllowanceTotal) }}
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

        @endif

    </div>

    {{-- 印鑑欄 --}}
    <div class="footer-right">

        <div class="stamp-area">

            <table class="stamp-table">

                <tr>
                    <th>社印</th>
                    <th>確認</th>
                    <th>本人</th>
                </tr>

                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>

            </table>

        </div>

    </div>

    <div class="clear"></div>

</div>

@endsection