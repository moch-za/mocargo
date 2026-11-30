@extends('layouts.app')

@section('title', 'Kendala & Exception — MoCargo')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Manajemen Kendala &amp; Exception</h1>
        <p class="text-sm text-slate-500">Pantau, investigasi, dan selesaikan gangguan pengiriman</p>
    </div>

    <form method="GET" action="{{ route('exceptions.index') }}" class="bg-white rounded-2xl p-4 border border-orange-100 shadow-sm flex flex-wrap gap-3">
        <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <option value="">Semua Status</option>
            @foreach(\App\Models\ShipmentException::STATUSES as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <select name="severity" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <option value="">Semua Tingkat</option>
            @foreach(\App\Models\ShipmentException::SEVERITIES as $sev)
                <option value="{{ $sev }}" @selected(request('severity') === $sev)>{{ $sev }}</option>
            @endforeach
        </select>
        <select name="exception_type" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <option value="">Semua Jenis</option>
            @foreach(\App\Models\ShipmentException::TYPES as $type)
                <option value="{{ $type }}" @selected(request('exception_type') === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl mocargo-gradient text-white font-semibold text-sm">Filter</button>
    </form>

    <div class="space-y-4">
        @forelse($exceptions as $exc)
            <div class="bg-white rounded-2xl p-5 border border-orange-100 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs">
                        <a href="{{ route('shipments.show', $exc->shipment) }}" class="font-bold text-orange-600 hover:underline">{{ $exc->shipment->shipment_number }}</a>
                        <span class="px-2 py-0.5 rounded-full font-bold {{ $exc->severity === 'HIGH' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">{{ $exc->severity }}</span>
                        <span class="px-2 py-0.5 rounded-full font-bold {{ $exc->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-700' : 'bg-orange-100 text-orange-700' }}">{{ $exc->status }}</span>
                        <span class="text-slate-400">{{ $exc->exception_type }}</span>
                    </div>
                    <div class="font-bold text-slate-900">{{ $exc->title }}</div>
                    <p class="text-sm text-slate-600">{{ $exc->description }}</p>
                    <div class="text-xs text-slate-400">
                        Terdeteksi: {{ $exc->detected_at->format('d M Y H:i') }}
                        @if($exc->resolved_at)
                            &bull; Diselesaikan: {{ $exc->resolved_at->format('d M Y H:i') }} ({{ $exc->resolution_notes }})
                        @endif
                    </div>
                </div>

                @if(auth()->user()->canManageOperations() && $exc->status !== 'RESOLVED')
                    <form method="POST" action="{{ route('exceptions.update', $exc) }}" class="flex flex-col sm:flex-row gap-2 shrink-0">
                        @csrf @method('PATCH')
                        <select name="status" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold">
                            <option value="INVESTIGATING" @selected($exc->status === 'INVESTIGATING')>INVESTIGATING</option>
                            <option value="RESOLVED">RESOLVED</option>
                        </select>
                        <input type="text" name="resolution_notes" placeholder="Catatan penyelesaian..." class="px-3 py-2 rounded-xl border border-slate-200 text-xs">
                        <button type="submit" class="px-4 py-2 rounded-xl mocargo-gradient text-white text-xs font-bold">Perbarui</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl p-10 text-center text-slate-400 border border-orange-100">Tidak ada data kendala.</div>
        @endforelse
    </div>

    {{ $exceptions->links() }}
</div>
@endsection
