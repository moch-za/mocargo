@extends('layouts.app')

@section('title', 'Ubah ' . $shipment->shipment_number . ' — MoCargo')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Ubah {{ $shipment->shipment_number }}</h1>
            <p class="text-sm text-slate-500">Perubahan status harus dilakukan melalui Event Pelacakan (Tracking Event)</p>
        </div>
        <a href="{{ route('shipments.show', $shipment) }}" class="text-sm font-semibold text-orange-600 hover:underline">&larr; Kembali ke Detail</a>
    </div>

    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="bg-white rounded-3xl p-6 lg:p-8 border border-orange-100 shadow-sm space-y-5">
        @csrf
        @method('PUT')
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Pelanggan</label>
                <select name="customer_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected($shipment->customer_id == $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Karier</label>
                <select name="carrier_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected($shipment->carrier_id == $carrier->id)>{{ $carrier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Asal</label>
                <select name="origin_location_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected($shipment->origin_location_id == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Tujuan</label>
                <select name="destination_location_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected($shipment->destination_location_id == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Kargo</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Berat (kg)</label>
                    <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', $shipment->weight_kg) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Volume (CBM)</label>
                    <input type="number" step="0.01" name="volume_cbm" value="{{ old('volume_cbm', $shipment->volume_cbm) }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Target Tiba (SLA)</label>
                <input type="datetime-local" name="expected_arrival_at" value="{{ $shipment->expected_arrival_at->format('Y-m-d\TH:i') }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Estimasi Tiba (ETA)</label>
                <input type="datetime-local" name="estimated_arrival_at" value="{{ optional($shipment->estimated_arrival_at)->format('Y-m-d\TH:i') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan</label>
            <textarea name="notes" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">{{ old('notes', $shipment->notes) }}</textarea>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('shipments.show', $shipment) }}" class="px-5 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-600">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl mocargo-gradient text-white font-bold text-sm shadow-sm">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
