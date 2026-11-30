@extends('layouts.app')

@section('title', 'Buat Pengiriman — MoCargo')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Buat Pengiriman Baru</h1>
            <p class="text-sm text-slate-500">Mendaftarkan pengiriman, event pelacakan awal, dan menghitung ETA/keterlambatan</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="text-sm font-semibold text-orange-600 hover:underline">&larr; Kembali</a>
    </div>

    <form method="POST" action="{{ route('shipments.store') }}" class="bg-white rounded-3xl p-6 lg:p-8 border border-orange-100 shadow-sm space-y-6">
        @csrf
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pelanggan</label>
                <select name="customer_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }} ({{ $customer->company_name ?: $customer->email }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Karier / Ekspedisi</label>
                <select name="carrier_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>{{ $carrier->name }} ({{ $carrier->service_type }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Lokasi Asal</label>
                <select name="origin_location_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_location_id') == $loc->id)>{{ $loc->name }} — {{ $loc->city }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Lokasi Tujuan</label>
                <select name="destination_location_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_location_id') == $loc->id)>{{ $loc->name }} — {{ $loc->city }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Kargo</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" required placeholder="mis. Elektronik Konsumen"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Berat (kg)</label>
                    <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', 1000) }}" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Volume (CBM)</label>
                    <input type="number" step="0.01" name="volume_cbm" value="{{ old('volume_cbm', 10) }}" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jadwal Keberangkatan</label>
                <input type="datetime-local" name="expected_departure_at" value="{{ old('expected_departure_at') }}"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Target Tiba (SLA)</label>
                <input type="datetime-local" name="expected_arrival_at" value="{{ old('expected_arrival_at') }}" required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Estimasi Tiba Saat Ini (ETA)</label>
                <input type="datetime-local" name="estimated_arrival_at" value="{{ old('estimated_arrival_at') }}"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Instruksi penanganan opsional"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
        </div>

        <div class="pt-4 border-t border-orange-100">
            <h2 class="text-sm font-bold text-slate-800 mb-3">Detail Barang / Item Kargo (Opsional)</h2>
            <div class="grid sm:grid-cols-4 gap-3">
                <input type="text" name="items[0][item_name]" placeholder="Nama Barang" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
                <input type="text" name="items[0][sku]" placeholder="SKU" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
                <input type="number" name="items[0][quantity]" placeholder="Jumlah" value="1" min="1" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
                <input type="number" step="0.01" name="items[0][weight_kg]" placeholder="Berat (kg)" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-600">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl mocargo-gradient text-white font-bold text-sm shadow-sm">Simpan Pengiriman</button>
        </div>
    </form>
</div>
@endsection
