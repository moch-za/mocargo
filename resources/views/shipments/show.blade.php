@extends('layouts.app')

@section('title', $shipment->shipment_number . ' — MoCargo')

@section('content')
@php
    $steps = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
    $currentIdx = array_search($shipment->current_status, $steps, true);
    $latestEvent = $shipment->trackingEvents->last();
@endphp

<div class="space-y-6">
    <!-- Header Atas -->
    <div class="bg-white rounded-3xl p-6 border border-orange-100 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-extrabold text-slate-900">{{ $shipment->shipment_number }}</h1>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $shipment->current_status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">
                    {{ $shipment->current_status }}
                </span>
                @if($shipment->is_delayed)
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">
                        TERLAMBAT +{{ $shipment->delay_hours }} jam ({{ $shipment->delay_severity }})
                    </span>
                @endif
            </div>
            <p class="text-sm text-slate-500 mt-1">
                {{ $shipment->origin->name }} ({{ $shipment->origin->city }}) &rarr; {{ $shipment->destination->name }} ({{ $shipment->destination->city }})
                &bull; Karier: <strong>{{ $shipment->carrier->name }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if(auth()->user()->canManageOperations())
                <a href="{{ route('shipments.edit', $shipment) }}" class="px-4 py-2 rounded-xl border border-orange-200 text-orange-700 text-sm font-semibold hover:bg-orange-50">Ubah</a>
                <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Hapus pengiriman ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-4 py-2 rounded-xl border border-red-200 text-red-600 text-sm font-semibold hover:bg-red-50">Hapus</button>
                </form>
            @endif
        </div>
    </div>

    <!-- Stepper Siklus Hidup -->
    <div class="bg-white rounded-2xl p-5 border border-orange-100 shadow-sm">
        <div class="grid grid-cols-5 gap-2">
            @foreach($steps as $idx => $step)
                @php $done = $currentIdx !== false && $idx <= $currentIdx; @endphp
                <div class="text-center">
                    <div class="h-2 rounded-full mb-2 {{ $done ? 'mocargo-gradient' : 'bg-slate-100' }}"></div>
                    <div class="text-[11px] font-bold {{ $done ? 'text-orange-700' : 'text-slate-400' }}">{{ $step }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Grid ETA & Cuaca -->
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl p-5 border border-orange-100 shadow-sm space-y-2">
            <div class="text-xs font-bold uppercase text-orange-600">Aturan ETA &amp; Keterlambatan Deterministik</div>
            <div class="text-sm"><span class="text-slate-400">Target Tiba (SLA):</span> <strong>{{ $shipment->expected_arrival_at->format('d M Y, H:i') }}</strong></div>
            <div class="text-sm"><span class="text-slate-400">Estimasi Tiba (ETA):</span> <strong>{{ optional($shipment->estimated_arrival_at)->format('d M Y, H:i') ?? 'Belum tersedia' }}</strong></div>
            <div class="text-xs p-3 rounded-xl {{ $shipment->is_delayed ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                {{ $shipment->delay_reason }}
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-orange-100 shadow-sm space-y-2">
            <div class="text-xs font-bold uppercase text-orange-600">Lokasi Terkini &amp; Kargo</div>
            <div class="text-sm font-bold text-slate-800">{{ $latestEvent?->location_name ?? $shipment->origin->name }}</div>
            <div class="text-xs text-slate-500">Pelanggan: {{ $shipment->customer->company_name ?: $shipment->customer->name }}</div>
            <div class="text-xs text-slate-500">Kargo: {{ $shipment->cargo_type }} &bull; {{ number_format($shipment->weight_kg) }} kg &bull; {{ $shipment->volume_cbm }} CBM</div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-orange-100 shadow-sm space-y-2">
            <div class="text-xs font-bold uppercase text-orange-600">Cuaca Tujuan (Open-Meteo API)</div>
            @if($weather['ok'])
                <div class="flex items-baseline gap-3">
                    <span class="text-2xl font-extrabold text-slate-900">{{ $weather['data']['temperature_c'] }}&deg;C</span>
                    <span class="text-sm font-semibold text-orange-600">{{ $weather['data']['condition'] }}</span>
                </div>
                <div class="text-xs text-slate-500">Angin: {{ $weather['data']['windspeed_kmh'] }} km/jam &bull; {{ $shipment->destination->city }}</div>
                <div class="text-[11px] text-slate-400 italic">Informasi cuaca tujuan saja; bukan bukti prediksi keterlambatan.</div>
            @else
                <div class="text-xs text-amber-700 bg-amber-50 p-3 rounded-xl">{{ $weather['error'] }}</div>
            @endif
        </div>
    </div>

    <!-- Peta + Timeline -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-2xl p-5 border border-orange-100 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-800">Peta Rute &amp; Pelacakan</h2>
                <span class="text-xs text-slate-400">Leaflet.js &bull; OpenStreetMap</span>
            </div>
            <div id="shipmentMap" class="h-80 rounded-xl border border-orange-100 z-10"></div>

            @if($shipment->items->isNotEmpty())
                <div class="pt-3">
                    <h3 class="text-xs font-bold uppercase text-slate-400 mb-2">Daftar Barang Kargo</h3>
                    <table class="w-full text-xs">
                        <thead><tr class="text-left text-slate-400 border-b"><th class="pb-1">Nama Barang</th><th class="pb-1">SKU</th><th class="pb-1">Jumlah</th><th class="pb-1">Berat</th></tr></thead>
                        <tbody class="divide-y divide-orange-50">
                            @foreach($shipment->items as $item)
                                <tr><td class="py-1.5 font-semibold">{{ $item->item_name }}</td><td>{{ $item->sku ?? '-' }}</td><td>{{ $item->quantity }}</td><td>{{ $item->weight_kg }} kg</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl p-5 border border-orange-100 shadow-sm">
            <h2 class="font-bold text-slate-800 mb-4">Linimasa Pelacakan Kronologis</h2>
            <div class="space-y-4 max-h-[28rem] overflow-y-auto pr-1">
                @foreach($shipment->trackingEvents as $event)
                    <div class="relative pl-6 pb-3 border-l-2 {{ $event->event_type === 'EXCEPTION' ? 'border-red-400' : 'border-orange-300' }}">
                        <span class="absolute -left-[7px] top-1 w-3 h-3 rounded-full {{ $event->event_type === 'EXCEPTION' ? 'bg-red-500' : 'bg-orange-500' }}"></span>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold {{ $event->event_type === 'EXCEPTION' ? 'text-red-600' : 'text-orange-700' }}">
                                {{ $event->event_type === 'EXCEPTION' ? 'KENDALA / EXCEPTION' : $event->status }}
                            </span>
                            <span class="text-slate-400">{{ $event->occurred_at->format('d M Y H:i') }}</span>
                        </div>
                        <div class="font-semibold text-sm text-slate-800 mt-0.5">{{ $event->location_name }}</div>
                        <p class="text-xs text-slate-600 mt-0.5">{{ $event->description }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Aksi Operator / Admin -->
    @if(auth()->user()->canManageOperations())
        <div class="grid lg:grid-cols-2 gap-6">
            <!-- Tambah Event Pelacakan -->
            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="bg-white rounded-2xl p-6 border border-orange-100 shadow-sm space-y-4">
                @csrf
                <h2 class="font-bold text-slate-800">Tambah Event Pelacakan / Transisi Status</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Event</label>
                        <select name="event_type" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                            <option value="STATUS_UPDATE">STATUS_UPDATE</option>
                            <option value="CHECKPOINT">CHECKPOINT</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status Berikutnya</label>
                        <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                            <option value="{{ $shipment->current_status }}">Tetap {{ $shipment->current_status }}</option>
                            @foreach($allowedNextStatuses as $next)
                                <option value="{{ $next }}">Transisi &rarr; {{ $next }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Hub / Lokasi</label>
                        <select name="location_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                            <option value="">Nama Lokasi Kustom</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Atau Nama Lokasi Kustom</label>
                        <input type="text" name="location_name" placeholder="mis. Selat Malaka" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Waktu Kejadian</label>
                        <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Pembaruan ETA (Opsional)</label>
                        <input type="datetime-local" name="estimated_arrival_at" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Deskripsi</label>
                    <input type="text" name="description" required placeholder="mis. Lolos pemeriksaan bea cukai &amp; berangkat dari terminal" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl mocargo-gradient text-white font-bold text-sm">Catat Event Pelacakan</button>
            </form>

            <!-- Laporkan Exception -->
            <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="bg-white rounded-2xl p-6 border border-orange-100 shadow-sm space-y-4">
                @csrf
                <h2 class="font-bold text-slate-800">Laporkan Kendala (Exception)</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Kendala</label>
                        <select name="exception_type" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                            @foreach(\App\Models\ShipmentException::TYPES as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tingkat Keparahan</label>
                        <select name="severity" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                            <option value="LOW">LOW</option>
                            <option value="MEDIUM" selected>MEDIUM</option>
                            <option value="HIGH">HIGH</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Judul Kendala</label>
                    <input type="text" name="title" required placeholder="mis. Penundaan Kepadatan Pelabuhan" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm"></textarea>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-red-600 text-white font-bold text-sm hover:bg-red-700 transition">Laporkan Kendala</button>
            </form>
        </div>
    @endif

    @if(auth()->user()->isCustomer() && count($allowedNextStatuses) > 0)
        <form method="POST" action="{{ route('shipments.status.update', $shipment) }}" class="bg-white rounded-2xl p-6 border border-orange-100 shadow-sm space-y-4">
            @csrf
            @method('PATCH')
            <h2 class="font-bold text-slate-800">Perbarui Status Pengiriman</h2>
            <div>
                <label for="status" class="block text-xs font-semibold text-slate-600 mb-1">Status Berikutnya</label>
                <select id="status" name="status" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    @foreach($allowedNextStatuses as $next)
                        <option value="{{ $next }}" @selected(old('status') === $next)>{{ $next }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status-description" class="block text-xs font-semibold text-slate-600 mb-1">Catatan (Opsional)</label>
                <textarea id="status-description" name="description" rows="2" maxlength="1000" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">{{ old('description') }}</textarea>
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-xl mocargo-gradient text-white font-bold text-sm">Simpan Status</button>
        </form>
    @endif
</div>
@endsection

@php
    $eventsJson = $shipment->trackingEvents->filter(function($e) {
        return !is_null($e->latitude) && !is_null($e->longitude);
    })->values()->map(function($e) {
        return [
            'lat' => (float) $e->latitude,
            'lng' => (float) $e->longitude,
            'status' => $e->status,
            'location' => $e->location_name,
            'time' => $e->occurred_at ? $e->occurred_at->format('d M Y H:i') : '',
            'type' => $e->event_type,
        ];
    });
@endphp

@push('scripts')
<script>
const origin = [{{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }}];
const dest = [{{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }}];
const events = {!! json_encode($eventsJson) !!};

const map = L.map('shipmentMap');
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const points = [origin];
L.marker(origin).addTo(map).bindPopup('<strong>Asal:</strong> {{ $shipment->origin->name }}');

events.forEach(ev => {
    const pt = [ev.lat, ev.lng];
    points.push(pt);
    L.circleMarker(pt, {
        radius: 7,
        color: ev.type === 'EXCEPTION' ? '#dc2626' : '#ea580c',
        fillColor: ev.type === 'EXCEPTION' ? '#ef4444' : '#f97316',
        fillOpacity: 0.9
    }).addTo(map).bindPopup(`<strong>${ev.status}</strong><br>${ev.location}<br><small>${ev.time}</small>`);
});

points.push(dest);
L.marker(dest).addTo(map).bindPopup('<strong>Tujuan:</strong> {{ $shipment->destination->name }}');

const polyline = L.polyline(points, { color: '#f97316', weight: 3, dashArray: '6, 6' }).addTo(map);
map.fitBounds(polyline.getBounds().pad(0.25));
</script>
@endpush
