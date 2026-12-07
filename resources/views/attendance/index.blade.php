<x-app-layout>

    <div class="max-w-7xl mx-auto py-10">

        <h1 class="text-2xl font-bold mb-5">
            個人出勤簿
        </h1>

        {{-- 検索 --}}
        <div class="bg-white border rounded p-5 mb-5">

            <div class="flex flex-wrap justify-between items-end gap-4">

                <form
                    method="GET"
                    class="flex flex-wrap gap-3 items-end">

                    {{-- 社員 --}}
                    <div>

                        <label class="block mb-1">
                            社員
                        </label>

                        <select
                            name="employee_id"
                            class="border rounded p-2 w-60">

                            <option value="">
                                選択してください
                            </option>

                            @foreach($employees as $employee)

                            <option
                                value="{{ $employee->id }}"
                                {{ $employeeId == $employee->id ? 'selected' : '' }}>

                                {{ $employee->status == '退職'
                            ? '【退職済】'.$employee->name
                            : $employee->name }}

                            </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- 月 --}}
                    <div>

                        <label class="block mb-1">
                            月
                        </label>

                        <input
                            type="month"
                            name="month"
                            value="{{ $month->format('Y-m') }}"
                            class="border rounded p-2">

                    </div>

                    <div>

                        <button
                            class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded">

                            表示

                        </button>

                    </div>

                </form>

                @if($employeeId)

                <div class="flex gap-2">

                    {{-- PDF表示 --}}
                    <a
                        href="{{ route('attendance.pdf',[
                    'employee_id'=>$employeeId,
                    'month'=>$month->format('Y-m')
                ]) }}"
                        target="_blank"
                        class="bg-gray-700 hover:bg-gray-800 text-white px-5 py-2 rounded shadow">

                        👁 PDF表示

                    </a>

                    {{-- PDFダウンロード --}}
                    <a
                        href="{{ route('attendance.pdf.download',[
                    'employee_id'=>$employeeId,
                    'month'=>$month->format('Y-m')
                ]) }}"
                        class="bg-red-600 hover:bg-red-700 text-white px-5 py-2 rounded shadow">

                        📥 PDFダウンロード

                    </a>

                </div>

                @endif

            </div>

        </div>


        {{-- 一覧 --}}
        @if($employeeId)

        <div class="bg-white border rounded p-5 overflow-x-auto">

            <table class="w-full border text-sm whitespace-nowrap">

                <thead class="bg-gray-100">

                    <tr>
                        <th class="border p-2">日付（曜日）</th>
                        <th class="border p-2">現場</th>
                        <th class="border p-2">作業内容</th>
                        <th class="border p-2">出勤</th>
                        <th class="border p-2">退勤</th>
                        <th class="border p-2">休憩</th>
                        <th class="border p-2">人工</th>
                        <th class="border p-2">残業</th>
                        <th class="border p-2">交通費</th>
                        <th class="border p-2">高速代</th>
                        <th class="border p-2">駐車場代</th>
                        <th class="border p-2">単価</th>
                        <th class="border p-2">作業手当</th>
                        <th class="border p-2">個人備考</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach($dailyRows as $row)

                    @php
                    $date = $row['date'];
                    $detail = $row['detail'];
                    $dayOfWeek = $date->dayOfWeek;

                    if ($dayOfWeek === 0) {
                    $rowClass = 'bg-gray-700 text-white';
                    } elseif ($dayOfWeek === 6) {
                    $rowClass = 'bg-white text-blue-600';
                    } else {
                    $rowClass = $loop->even
                    ? 'bg-gray-50'
                    : 'bg-white';
                    }
                    @endphp

                    <tr class="{{ $rowClass }}">

                        <td class="border p-2 text-center">
                            {{ $date->format('Y/m/d') }}
                            ({{ ['日','月','火','水','木','金','土'][$dayOfWeek] }})
                        </td>

                        <td class="border p-2">
                            {{ $detail?->dailyReport?->site?->name ?? '' }}
                        </td>

                        <td class="border p-2">
                            {{ $detail?->workType?->name ?? '' }}
                        </td>

                        <td class="border p-2 text-center">
                            {{ $detail?->start_time_formatted ?? '' }}
                        </td>

                        <td class="border p-2 text-center">
                            {{ $detail?->end_time_formatted ?? '' }}
                        </td>

                        <td class="border p-2 text-center">
                            {{ $detail ? $detail->break_hours_formatted . 'h' : '' }}
                        </td>

                        <td class="border p-2 text-center">
                            {{ $detail?->man_hours ?? '' }}
                        </td>

                        <td class="border p-2 text-center">
                            {{ $detail?->overtime_hours ?? '' }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ $detail ? number_format($detail->transportation_cost) : '' }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ $detail ? number_format($detail->expressway_cost) : '' }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ $detail ? number_format($detail->parking_cost) : '' }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ $detail ? number_format($detail->unit_price) : '' }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ $detail ? number_format($detail->work_allowance) : '' }}
                        </td>

                        <td class="border p-2">
                            {{ $detail?->note ?? '' }}
                        </td>

                    </tr>

                    @endforeach

                </tbody>

                <tfoot class="bg-gray-100 font-bold">

                    <tr>

                        <td colspan="6" class="border p-2 text-right">
                            合計
                        </td>

                        <td class="border p-2 text-right">
                            {{ $totalManHours }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ $totalOvertime }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ number_format($totalTransportation) }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ number_format($totalExpressway) }}
                        </td>

                        <td class="border p-2 text-right">
                            {{ number_format($totalParking) }}
                        </td>

                        <td></td>

                        <td class="border p-2 text-right">
                            {{ number_format($totalWorkAllowance) }}
                        </td>

                        <td></td>

                    </tr>

                </tfoot>

            </table>

            {{-- 固定手当 --}}
            @if($fixedAllowances->count())

            <div class="bg-white border rounded p-5 mt-5">

                <h2 class="font-bold text-lg mb-3">
                    固定手当
                </h2>

                <table class="w-full border">

                    <thead class="bg-gray-100">
                        <tr>
                            <th class="border p-2">手当名</th>
                            <th class="border p-2">金額</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach($fixedAllowances as $allowance)

                        <tr>
                            <td class="border p-2">
                                {{ $allowance->allowance_name }}
                            </td>

                            <td class="border p-2 text-right">
                                {{ number_format($allowance->amount) }}
                            </td>
                        </tr>

                        @endforeach

                    </tbody>

                    <tfoot class="bg-gray-100 font-bold">
                        <tr>
                            <td class="border p-2 text-right">
                                合計
                            </td>

                            <td class="border p-2 text-right">
                                {{ number_format($fixedAllowanceTotal) }}
                            </td>
                        </tr>
                    </tfoot>

                </table>

            </div>

            @endif

        </div>

        @endif

    </div>

</x-app-layout>