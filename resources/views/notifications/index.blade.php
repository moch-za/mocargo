@extends('layouts.app')

@section('title', 'Notifikasi — MoCargo')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Notifikasi</h1>
            <p class="text-sm text-slate-500">Pembaruan status pengiriman, peringatan keterlambatan, dan info kendala</p>
        </div>
        <form method="POST" action="{{ route('notifications.readAll') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl border border-orange-200 text-orange-700 text-xs font-bold hover:bg-orange-50">Tandai Semua Dibaca</button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notif)
            <div class="bg-white rounded-2xl p-4 border {{ $notif->read_at ? 'border-slate-100 opacity-75' : 'border-orange-200 shadow-sm' }} flex items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        @if(!$notif->read_at)
                            <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                        @endif
                        <span class="font-bold text-sm text-slate-900">{{ $notif->title }}</span>
                        <span class="text-xs text-slate-400">{{ $notif->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1">{{ $notif->message }}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($notif->shipment)
                        <a href="{{ route('shipments.show', $notif->shipment) }}" class="text-xs font-semibold text-orange-600 hover:underline">Lihat</a>
                    @endif
                    @if(!$notif->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notif) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-orange-50 text-orange-700 text-xs font-semibold">Tandai Dibaca</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-10 text-center text-slate-400 border border-orange-100">Belum ada notifikasi.</div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
@endsection
