@extends('layouts.app')

@section('title', 'Dasbor — MoCargo')

@php
    $mapShipmentsJson = $mapShipments->map(function($s) {
        return [
            'id' => $s->id,
            'number' => $s->shipment_number,
            'carrier' => $s->carrier ? $s->carrier->name : '-',
            'customer' => $s->customer ? ($s->customer->company_name ?: $s->customer->name) : '-',
            'status' => $s->current_status,
            'is_delayed' => (bool) $s->is_delayed,
            'delay_hours' => (float) $s->delay_hours,
            'delay_severity' => $s->delay_severity,
            'url' => route('shipments.show', $s),
            'origin' => [
                'name' => $s->origin ? $s->origin->name : '',
                'city' => $s->origin ? $s->origin->city : '',
                'lat' => $s->origin ? (float) $s->origin->latitude : 0,
                'lng' => $s->origin ? (float) $s->origin->longitude : 0,
            ],
            'destination' => [
                'name' => $s->destination ? $s->destination->name : '',
                'city' => $s->destination ? $s->destination->city : '',
                'lat' => $s->destination ? (float) $s->destination->latitude : 0,
                'lng' => $s->destination ? (float) $s->destination->longitude : 0,
            ],
            'latest' => $s->latestTrackingEvent ? [
                'location' => $s->latestTrackingEvent->location_name,
                'desc' => $s->latestTrackingEvent->description,
                'time' => $s->latestTrackingEvent->occurred_at ? $s->latestTrackingEvent->occurred_at->format('d M Y H:i') : '',
                'lat' => (float) ($s->latestTrackingEvent->latitude ?? ($s->origin ? $s->origin->latitude : 0)),
                'lng' => (float) ($s->latestTrackingEvent->longitude ?? ($s->origin ? $s->origin->longitude : 0)),
            ] : null,
        ];
    });
@endphp

@section('content')
<div class="space-y-6">
    <!-- Hero Header -->
    <div class="mocargo-gradient rounded-3xl p-6 lg:p-8 text-white shadow-lg shadow-orange-200/60 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="text-xs uppercase tracking-widest text-orange-100 font-semibold">Pusat Kendali MoCargo</div>
            <h1 class="text-2xl lg:text-3xl font-extrabold mt-1">Selamat datang, {{ auth()->user()->name }}</h1>
            <p class="text-sm text-orange-50 mt-1">
                Metrik operasional langsung dari basis data &bull; Batas peringatan keterlambatan: {{ $alertThreshold }} jam
            </p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('shipments.index') }}" class="px-4 py-2.5 rounded-xl bg-white/20 backdrop-blur text-white text-sm font-semibold hover:bg-white/30 transition">
                Lihat Semua Pengiriman
            </a>
            @if(auth()->user()->canManageOperations())
                <a href="{{ route('shipments.create') }}" class="px-4 py-2.5 rounded-xl bg-white text-orange-600 text-sm font-bold shadow-sm hover:bg-orange-50 transition">
                    + Buat Pengiriman
                </a>
            @endif
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-orange-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-400 uppercase">Total Pengiriman</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalShipments }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-orange-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-400 uppercase">Dalam Perjalanan</div>
            <div class="text-2xl font-extrabold text-orange-600 mt-1">{{ $inTransitCount }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-orange-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-400 uppercase">Terkirim</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $deliveredCount }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-orange-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-400 uppercase">Terlambat</div>
            <div class="text-2xl font-extrabold text-red-600 mt-1">{{ $delayedCount }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-orange-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-400 uppercase">Kendala Aktif</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $openExceptionsCount }}</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-orange-100 shadow-sm">
            <div class="text-xs font-semibold text-slate-400 uppercase">Rasio Delay / Kendala</div>
            <div class="text-xl font-extrabold text-slate-900 mt-1">{{ $delayRate }}% <span class="text-xs font-normal text-slate-400">/ {{ $exceptionRate }}%</span></div>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl p-6 border border-orange-100 shadow-sm">
            <h2 class="font-bold text-slate-800 mb-4">Pengiriman berdasarkan Status</h2>
            <div class="h-64">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-6 border border-orange-100 shadow-sm">
            <h2 class="font-bold text-slate-800 mb-4">Pengiriman berdasarkan Karier</h2>
            <div class="h-64">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Peta Monitoring Pengiriman / Rute Pengiriman -->
    <div class="bg-white rounded-3xl p-6 border border-orange-100 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">
                    {{ auth()->user()->isCustomer() ? 'Peta Rute Pengiriman Anda' : 'Peta Monitoring Pengiriman Global' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ auth()->user()->isCustomer() ? 'Pemetaan visual rute dan posisi perjalanan dari pengiriman Anda' : 'Pemetaan visual rute, titik asal, posisi perjalanan terkini, dan destinasi seluruh pengiriman aktif' }}
                </p>
            </div>

            <!-- Legenda Peta -->
            <div class="flex items-center gap-4 text-xs font-medium text-slate-600 flex-wrap">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Titik Asal
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span> Posisi Terkini
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Titik Tujuan
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> Terlambat
                </span>
            </div>
        </div>

        <!-- Kontainer Peta Leaflet -->
        <div class="rounded-2xl overflow-hidden border border-orange-100 shadow-inner">
            <div id="adminShipmentMap" class="w-full h-96 lg:h-[440px] z-10"></div>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-400 pt-1">
            <span>Diberdayakan oleh Leaflet.js &amp; OpenStreetMap &bull; Klik marker atau garis rute untuk melihat detail pengiriman</span>
            <span class="text-orange-600 font-semibold">{{ $mapShipments->count() }} Pengiriman Terpetakan</span>
        </div>
    </div>

    <!-- Recent Shipments & Open Exceptions -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-2xl p-6 border border-orange-100 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-slate-800">Pengiriman Terbaru</h2>
                <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-orange-600 hover:underline">Lihat semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-400 border-b border-orange-100">
                            <th class="pb-2">No. Pengiriman</th>
                            <th class="pb-2">Rute</th>
                            <th class="pb-2">Status</th>
                            <th class="pb-2">ETA / Keterlambatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-orange-50">
                        @forelse($recentShipments as $shipment)
                            <tr class="hover:bg-orange-50/40">
                                <td class="py-3 font-semibold">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="text-orange-600 hover:underline">{{ $shipment->shipment_number }}</a>
                                    <div class="text-xs text-slate-400 font-normal">{{ $shipment->carrier->name }}</div>
                                </td>
                                <td class="py-3 text-xs">
                                    {{ $shipment->origin->city }} &rarr; {{ $shipment->destination->city }}
                                </td>
                                <td class="py-3">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-orange-100 text-orange-700">
                                        {{ $shipment->current_status }}
                                    </span>
                                </td>
                                <td class="py-3 text-xs">
                                    <div>{{ $shipment->expected_arrival_at->format('d M Y') }}</div>
                                    @if($shipment->is_delayed)
                                        <span class="text-red-600 font-semibold">+{{ $shipment->delay_hours }} jam ({{ $shipment->delay_severity }})</span>
                                    @else
                                        <span class="text-emerald-600 font-semibold">Tepat Waktu</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada data pengiriman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl p-6 border border-orange-100 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-slate-800">Kendala / Exception Aktif</h2>
                <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-orange-600 hover:underline">Kelola &rarr;</a>
            </div>
            <div class="space-y-3">
                @forelse($openExceptions as $exc)
                    <a href="{{ route('shipments.show', $exc->shipment) }}" class="block p-3.5 rounded-xl border border-orange-100 hover:border-orange-300 bg-orange-50/30 transition">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-orange-700">{{ $exc->shipment->shipment_number }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $exc->severity === 'HIGH' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $exc->severity }} &bull; {{ $exc->status }}
                            </span>
                        </div>
                        <div class="font-semibold text-sm text-slate-800 mt-1">{{ $exc->title }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">{{ $exc->exception_type }} &bull; Terdeteksi {{ $exc->detected_at->diffForHumans() }}</div>
                    </a>
                @empty
                    <div class="py-8 text-center text-sm text-slate-400">Tidak ada kendala aktif. Operasional berjalan lancar!</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const statusData = @json($statusDistribution);
const carrierData = @json($carrierDistribution);

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: Object.keys(statusData),
        datasets: [{
            data: Object.values(statusData),
            backgroundColor: ['#f97316', '#fb923c', '#fdba74', '#ea580c', '#10b981', '#94a3b8'],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

new Chart(document.getElementById('carrierChart'), {
    type: 'bar',
    data: {
        labels: Object.keys(carrierData),
        datasets: [{
            label: 'Pengiriman',
            data: Object.values(carrierData),
            backgroundColor: '#f97316',
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        plugins: { legend: { display: false } }
    }
});

// Inisialisasi Peta Monitoring Dashboard
document.addEventListener('DOMContentLoaded', function () {
    const mapContainer = document.getElementById('adminShipmentMap');
    if (!mapContainer) return;

    const map = L.map('adminShipmentMap');
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const shipments = {!! json_encode($mapShipmentsJson) !!};
    const allBounds = [];

    shipments.forEach(function (s) {
        if (!s.origin.lat || !s.origin.lng || !s.destination.lat || !s.destination.lng) return;

        const origPt = [s.origin.lat, s.origin.lng];
        const destPt = [s.destination.lat, s.destination.lng];
        allBounds.push(origPt, destPt);

        // Marker Asal
        L.circleMarker(origPt, {
            radius: 6,
            color: '#059669',
            fillColor: '#10b981',
            fillOpacity: 0.9,
            weight: 2
        }).addTo(map).bindPopup(`
            <div class="text-xs">
                <strong>Asal: ${s.origin.name}</strong><br>
                <span>${s.origin.city}</span><br>
                <small class="text-slate-500">Pengiriman: ${s.number}</small>
            </div>
        `);

        // Marker Tujuan
        L.circleMarker(destPt, {
            radius: 6,
            color: '#2563eb',
            fillColor: '#3b82f6',
            fillOpacity: 0.9,
            weight: 2
        }).addTo(map).bindPopup(`
            <div class="text-xs">
                <strong>Tujuan: ${s.destination.name}</strong><br>
                <span>${s.destination.city}</span><br>
                <small class="text-slate-500">Pengiriman: ${s.number}</small>
            </div>
        `);

        // Rute dan Titik Terkini
        const routePoints = [origPt];

        if (s.latest && s.latest.lat && s.latest.lng) {
            const latestPt = [s.latest.lat, s.latest.lng];
            routePoints.push(latestPt);
            allBounds.push(latestPt);

            const isDelayed = s.is_delayed;
            L.circleMarker(latestPt, {
                radius: 8,
                color: isDelayed ? '#dc2626' : '#ea580c',
                fillColor: isDelayed ? '#ef4444' : '#f97316',
                fillOpacity: 1,
                weight: 2
            }).addTo(map).bindPopup(`
                <div class="text-xs" style="min-width: 170px;">
                    <div style="font-weight: bold; color: ${isDelayed ? '#dc2626' : '#ea580c'}; font-size: 13px;">
                        ${s.number}
                    </div>
                    <div><strong>Status:</strong> ${s.status}</div>
                    <div><strong>Karier:</strong> ${s.carrier}</div>
                    <div><strong>Pelanggan:</strong> ${s.customer}</div>
                    <div><strong>Posisi:</strong> ${s.latest.location}</div>
                    <div style="margin: 4px 0; color: #475569;">${s.latest.desc}</div>
                    ${isDelayed ? `<div style="color: #dc2626; font-weight: bold;">Terlambat +${s.delay_hours} jam (${s.delay_severity})</div>` : '<div style="color: #059669; font-weight: bold;">Tepat Waktu</div>'}
                    <div style="margin-top: 6px;">
                        <a href="${s.url}" style="color: #ea580c; font-weight: bold; text-decoration: underline;">
                            Buka Detail Pengiriman &rarr;
                        </a>
                    </div>
                </div>
            `);
        }

        routePoints.push(destPt);

        // Garis Rute
        L.polyline(routePoints, {
            color: s.is_delayed ? '#f87171' : '#fb923c',
            weight: 2.5,
            dashArray: '6, 6',
            opacity: 0.8
        }).addTo(map);
    });

    if (allBounds.length > 0) {
        map.fitBounds(L.latLngBounds(allBounds).pad(0.15));
    } else {
        map.setView([-2.5, 118], 4);
    }
});
</script>
@endpush
