@extends('layouts.app')

@section('title', 'Pengiriman — MoCargo')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Daftar Pengiriman</h1>
            <p class="text-sm text-slate-500">Cari, filter, dan pantau siklus hidup pengiriman global</p>
        </div>
        @if(auth()->user()->canManageOperations())
            <a href="{{ route('shipments.create') }}" class="px-5 py-2.5 rounded-xl mocargo-gradient text-white font-bold text-sm shadow-sm hover:opacity-95 transition">
                + Buat Pengiriman
            </a>
        @endif
    </div>

    <!-- Bilah Pencarian & Filter -->
    <form method="GET" action="{{ route('shipments.index') }}" class="bg-white rounded-2xl p-5 border border-orange-100 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="No. pengiriman atau kargo..."
            class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">

        <select name="status" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
            <option value="">Semua Status</option>
            @foreach(\App\Models\Shipment::STATUSES as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>

        <select name="carrier_id" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
            <option value="">Semua Karier</option>
            @foreach($carriers as $carrier)
                <option value="{{ $carrier->id }}" @selected(request('carrier_id') == $carrier->id)>{{ $carrier->name }}</option>
            @endforeach
        </select>

        <select name="delayed" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
            <option value="">Keterlambatan: Semua</option>
            <option value="1" @selected(request('delayed') === '1')>Terlambat Saja</option>
            <option value="0" @selected(request('delayed') === '0')>Tepat Waktu Saja</option>
        </select>

        <select name="sort_by" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
            <option value="created_at" @selected(request('sort_by') === 'created_at')>Urut: Terbaru</option>
            <option value="expected_arrival_at" @selected(request('sort_by') === 'expected_arrival_at')>Urut: Perkiraan Tiba</option>
            <option value="delay_hours" @selected(request('sort_by') === 'delay_hours')>Urut: Jam Terlambat</option>
            <option value="shipment_number" @selected(request('sort_by') === 'shipment_number')>Urut: No. Pengiriman</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2 rounded-xl mocargo-gradient text-white font-semibold text-sm">Filter</button>
            <a href="{{ route('shipments.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50">Reset</a>
        </div>
    </form>

    <!-- Tabel Pengiriman -->
    <div class="bg-white rounded-2xl border border-orange-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-orange-50/70 text-left text-xs font-bold text-orange-800 uppercase">
                    <tr>
                        <th class="px-5 py-3.5">No. Pengiriman</th>
                        <th class="px-5 py-3.5">Pelanggan &amp; Kargo</th>
                        <th class="px-5 py-3.5">Karier</th>
                        <th class="px-5 py-3.5">Asal &rarr; Tujuan</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">ETA &amp; Keterlambatan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-orange-50">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-orange-50/30 transition">
                            <td class="px-5 py-4 font-bold">
                                <a href="{{ route('shipments.show', $shipment) }}" class="text-orange-600 hover:underline">{{ $shipment->shipment_number }}</a>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">{{ $shipment->customer->company_name ?: $shipment->customer->name }}</div>
                                <div class="text-xs text-slate-500">{{ $shipment->cargo_type }} ({{ number_format($shipment->weight_kg) }} kg)</div>
                            </td>
                            <td class="px-5 py-4 text-slate-700">{{ $shipment->carrier->name }}</td>
                            <td class="px-5 py-4 text-xs">
                                <div class="font-semibold">{{ $shipment->origin->city }} ({{ $shipment->origin->code }})</div>
                                <div class="text-slate-400">&darr; {{ $shipment->destination->city }} ({{ $shipment->destination->code }})</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $shipment->current_status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">
                                    {{ $shipment->current_status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <div>Target: {{ $shipment->expected_arrival_at->format('d M Y H:i') }}</div>
                                @if($shipment->is_delayed)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-red-100 text-red-700 font-bold">
                                        +{{ $shipment->delay_hours }} jam ({{ $shipment->delay_severity }})
                                    </span>
                                @else
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Tepat Waktu</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-x-2">
                                <a href="{{ route('shipments.show', $shipment) }}" class="text-orange-600 font-semibold hover:underline">Lacak</a>
                                @if(auth()->user()->canManageOperations())
                                    <a href="{{ route('shipments.edit', $shipment) }}" class="text-slate-500 hover:text-slate-800">Ubah</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">Tidak ada pengiriman yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-orange-100">
            {{ $shipments->links() }}
        </div>
    </div>
</div>
@endsection
