<x-app-layout>

    <div class="max-w-3xl mx-auto py-10">

        <h1 class="text-2xl font-bold mb-5">
            元請け編集
        </h1>

        <form action="{{ route('clients.update', $client) }}"
            method="POST"
            class="space-y-5">

            @method('PUT')
            @csrf

            <div>
                <label class="block mb-1">名前</label>

                <input type="text"
                    name="name"
                    class="w-full border rounded p-2"
                    value="{{ old('name', $client->name) }}">
            </div>

            {{-- 郵便番号 --}}
            <div>
                <label class="block mb-1">
                    郵便番号
                </label>

                <input type="text"
                    name="postal_code"
                    class="w-full border rounded p-2"
                    value="{{ old('postal_code', $client->postal_code) }}"
                    placeholder="例：060-0001">
            </div>

            <div>
                <label class="block mb-1">
                    住所
                </label>

                <textarea
                    name="address"
                    class="border rounded w-full"
                    rows="2"
                    placeholder="例：北海道札幌市○○区○○1-2-3">{{ old('address', $client->address) }}</textarea>
            </div>

            @php
            $fields = [
            'demolition_unit_price' => '解体単価',
            'heavy_equipment_unit_price' => '重機単価',
            'heavy_equipment2_unit_price' => '重機2単価',
            'chipping_unit_price' => 'はつり単価',
            'asbestos_unit_price' => '石綿単価',
            'truck_unit_price' => 'トラック単価',
            'unic_unit_price' => 'ユニック単価',
            ];
            @endphp

            @foreach($fields as $field => $label)
            <div>
                <label class="block mb-1">
                    {{ $label }}
                </label>

                <input type="number"
                    name="{{ $field }}"
                    class="w-full border rounded p-2"
                    value="{{ old($field, $client->$field) }}">
            </div>
            @endforeach

            <a
                href="{{ route('clients.monthly-prices', $client) }}"
                class="inline-block bg-green-600 hover:bg-green-600 text-white px-5 py-2 rounded">
                月別単価を設定
            </a>

            <button class="bg-blue-600 text-white px-5 py-2 rounded">
                更新
            </button>

        </form>

    </div>

</x-app-layout>