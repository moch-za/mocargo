@extends('layouts.app')

@section('title', 'Log Audit — MoCargo')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-extrabold text-slate-900">Jejak Audit Sistem (Audit Trail)</h1>
    <div class="bg-white rounded-2xl border border-orange-100 shadow-sm overflow-hidden">
        <table class="w-full text-xs">
            <thead class="bg-orange-50/70 text-left font-bold text-orange-800 uppercase">
                <tr>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Aktor</th>
                    <th class="px-5 py-3">Aksi</th>
                    <th class="px-5 py-3">Entitas</th>
                    <th class="px-5 py-3">Perubahan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-orange-50">
                @foreach($logs as $log)
                    <tr>
                        <td class="px-5 py-3 text-slate-500">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="px-5 py-3 font-semibold">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="px-5 py-3"><span class="px-2 py-0.5 rounded bg-orange-100 text-orange-700 font-bold">{{ $log->action }}</span></td>
                        <td class="px-5 py-3">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                        <td class="px-5 py-3 font-mono text-[11px] text-slate-600">{{ json_encode($log->new_values) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-4 border-t border-orange-100">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
