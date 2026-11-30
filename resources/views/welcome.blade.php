@extends('layouts.guest')

@section('title', 'MoCargo — Visibilitas & Pelacakan Pengiriman Global')

@section('content')
<section class="max-w-3xl mx-auto px-5 pt-16 pb-14 text-center">
    <div class="space-y-6">
        <div>
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-orange-100 text-orange-700 text-xs font-bold tracking-wide uppercase">
                Platform Visibilitas &amp; Pelacakan Pengiriman Global
            </span>
        </div>

        <h1 class="text-4xl lg:text-5xl font-extrabold text-slate-900 leading-tight">
            Pantau Setiap Perjalanan dengan Kejelasan Real-Time <span class="bg-gradient-to-r from-orange-600 to-amber-500 bg-clip-text text-transparent">MoCargo</span>.
        </h1>

        <p class="text-slate-600 text-base leading-relaxed max-w-2xl mx-auto">
            Satukan siklus hidup pengiriman, riwayat pelacakan historis, aturan ETA &amp; keterlambatan deterministik, serta penanganan kendala dalam satu platform logistik terpadu.
        </p>

        <!-- Pencarian Cepat Nomor Pengiriman -->
        <div class="bg-white p-2 rounded-2xl shadow-lg shadow-orange-100/80 border border-orange-100 max-w-xl mx-auto text-left">
            <form method="GET" action="{{ route('landing') }}" class="flex flex-col sm:flex-row gap-2">
                <input
                    type="text"
                    name="track"
                    value="{{ request('track') }}"
                    placeholder="Masukkan Nomor Pengiriman (mis. MCG-2026-0001)"
                    class="flex-1 px-4 py-3 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-orange-400"
                >
                <button type="submit" class="px-6 py-3 rounded-xl mocargo-gradient text-white font-semibold text-sm shadow-sm hover:opacity-95 transition">
                    Lacak Cepat
                </button>
            </form>
        </div>

        <!-- Nomor Contoh Demo -->
        <div class="flex items-center justify-center gap-2 flex-wrap text-xs text-slate-500 pt-1">
            <span class="font-semibold text-slate-600">Coba nomor demo:</span>
            <a href="{{ route('landing', ['track' => 'MCG-2026-0001']) }}" class="px-2.5 py-1 rounded-lg bg-orange-50 border border-orange-200 text-orange-700 font-mono hover:bg-orange-100 transition">MCG-2026-0001</a>
            <a href="{{ route('landing', ['track' => 'MCG-2026-0002']) }}" class="px-2.5 py-1 rounded-lg bg-orange-50 border border-orange-200 text-orange-700 font-mono hover:bg-orange-100 transition">MCG-2026-0002</a>
            <a href="{{ route('landing', ['track' => 'MCG-2026-0004']) }}" class="px-2.5 py-1 rounded-lg bg-orange-50 border border-orange-200 text-orange-700 font-mono hover:bg-orange-100 transition">MCG-2026-0004</a>
        </div>

        @if(request()->filled('track'))
            @if($tracked)
                <!-- Kartu Hasil Pelacakan -->
                <div class="bg-white rounded-2xl border border-orange-200 p-6 shadow-sm max-w-xl mx-auto text-left space-y-4 mt-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xs text-slate-400 font-medium">Nomor Pengiriman</div>
                            <div class="font-extrabold text-xl text-slate-900">{{ $tracked->shipment_number }}</div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $tracked->current_status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">
                            {{ $tracked->current_status }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs pt-3 border-t border-orange-50">
                        <div>
                            <div class="text-slate-400">Rute</div>
                            <div class="font-semibold text-slate-800 mt-0.5">{{ $tracked->origin->city }} &rarr; {{ $tracked->destination->city }}</div>
                        </div>
                        <div>
                            <div class="text-slate-400">Karier / Ekspedisi</div>
                            <div class="font-semibold text-slate-800 mt-0.5">{{ $tracked->carrier->name }}</div>
                        </div>
                        <div>
                            <div class="text-slate-400">Perkiraan Tiba (SLA)</div>
                            <div class="font-medium text-slate-700 mt-0.5">{{ $tracked->expected_arrival_at->format('d M Y, H:i') }}</div>
                        </div>
                        <div>
                            <div class="text-slate-400">Status Keterlambatan</div>
                            <div class="font-semibold mt-0.5 {{ $tracked->is_delayed ? 'text-red-600' : 'text-emerald-600' }}">
                                {{ $tracked->is_delayed ? "Terlambat ({$tracked->delay_hours}h - {$tracked->delay_severity})" : 'Tepat Waktu' }}
                            </div>
                        </div>
                    </div>

                    @if($tracked->latestTrackingEvent)
                        <div class="text-xs bg-orange-50/70 border border-orange-100 rounded-xl p-3 text-slate-700">
                            <div class="font-bold text-orange-800">Titik Terakhir: {{ $tracked->latestTrackingEvent->location_name }}</div>
                            <div class="mt-0.5 text-slate-600">{{ $tracked->latestTrackingEvent->description }}</div>
                        </div>
                    @endif

                    <div class="pt-1 flex items-center justify-between text-xs">
                        <span class="text-slate-400">Kargo: {{ $tracked->cargo_type }}</span>
                        <a href="{{ route('login') }}" class="font-semibold text-orange-600 hover:underline">
                            Masuk untuk Dasbor Lengkap &rarr;
                        </a>
                    </div>
                </div>
            @else
                <div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl px-5 py-4 text-sm max-w-xl mx-auto text-left mt-6">
                    Pengiriman dengan nomor <strong>{{ request('track') }}</strong> tidak ditemukan. Coba gunakan nomor demo di atas.
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
