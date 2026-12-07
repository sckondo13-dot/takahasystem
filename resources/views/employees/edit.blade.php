<x-app-layout>

    <div class="max-w-3xl mx-auto py-10">

        <h1 class="text-2xl font-bold mb-5">
            従業員編集
        </h1>

        <form action="{{ route('employees.update', $employee) }}"
            method="POST"
            class="space-y-5">

            @csrf
            @method('PUT')

            <div>
                <div class="mb-3">
                    <label class="block mb-1">
                        名前
                    </label>

                    <input type="text"
                        name="name"
                        class="w-full border rounded p-2"
                        value="{{ old('name', $employee->name) }}">

                    @error('name')
                    <div class="text-red-500 text-sm">
                        {{ $message }}
                    </div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label class="block mb-1">
                        本名（出勤簿表示用）
                    </label>

                    <input type="text"
                        name="real_name"
                        class="w-full border rounded p-2"
                        value="{{ old('real_name', $employee->real_name) }}">

                    @error('real_name')
                    <div class="text-red-500 text-sm">
                        {{ $message }}
                    </div>
                    @enderror
                </div>
                <div class="mb-3">

                    <label class="block mb-1">
                        雇用日
                    </label>

                    <input
                        type="date"
                        name="hire_date"
                        class="w-full border rounded p-2"
                        value="{{ old('hire_date', optional($employee->hire_date)->format('Y-m-d')) }}"
                        required>

                    @error('hire_date')
                    <div class="text-red-500 text-sm">
                        {{ $message }}
                    </div>
                    @enderror

                </div>

                <div class="mb-3">

                    <label class="block mb-1">
                        退職日
                    </label>

                    <input
                        type="date"
                        name="retirement_date"
                        class="w-full border rounded p-2"
                        value="{{ old('retirement_date', optional($employee->retirement_date)->format('Y-m-d')) }}">

                    @error('retirement_date')
                    <div class="text-red-500 text-sm">
                        {{ $message }}
                    </div>
                    @enderror

                </div>
                <div class="mt-6">

                    <h3 class="font-bold mb-3">

                        手当設定

                    </h3>

                    {{-- 固定手当 --}}
                    <div class="mb-4">

                        <div class="font-bold text-blue-600 mb-2">

                            固定手当

                        </div>

                        @foreach($allowances->where('type', 'fixed') as $allowance)

                        <label class="block">

                            <input
                                type="checkbox"
                                name="allowances[]"
                                value="{{ $allowance->id }}"
                                {{ in_array($allowance->id, $currentAllowances) ? 'checked' : '' }}>

                            {{ $allowance->name }}

                            （{{ number_format($allowance->amount) }}円）

                        </label>

                        @endforeach

                    </div>

                    {{-- 作業手当 --}}
                    <div>

                        <div class="font-bold text-green-600 mb-2">

                            作業手当対象

                        </div>

                        @foreach($allowances->where('type', 'work') as $allowance)

                        <label class="block">

                            <input
                                type="checkbox"
                                name="allowances[]"
                                value="{{ $allowance->id }}"
                                {{ in_array($allowance->id, $currentAllowances) ? 'checked' : '' }}>

                            {{ $allowance->name }}

                            （{{ number_format($allowance->amount) }}円）

                        </label>

                        @endforeach

                    </div>

                </div>

            </div>

            <button class="bg-blue-500 text-white px-5 py-2 rounded">

                更新

            </button>

        </form>

    </div>

</x-app-layout>