@extends('layouts.app')

@section('title', 'Pengaturan Delay — MoCargo')

@section('content')
<div class="max-w-xl space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Ambang Batas Keterlambatan (Delay Threshold)</h1>
        <p class="text-sm text-slate-500">Sesuaikan aturan tingkat keparahan ETA deterministik yang digunakan oleh EtaService</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white rounded-2xl p-6 border border-orange-100 shadow-sm space-y-4">
        @csrf
        @foreach($settings as $setting)
            <div>
                <label class="block text-xs font-bold uppercase text-slate-700 mb-1">{{ str_replace('_', ' ', $setting->key) }}</label>
                <input type="number" step="1" name="{{ $setting->key }}" value="{{ $setting->value }}" required
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm">
                <p class="text-xs text-slate-400 mt-1">{{ $setting->description }}</p>
            </div>
        @endforeach
        <button type="submit" class="px-6 py-2.5 rounded-xl mocargo-gradient text-white font-bold text-sm">Simpan Pengaturan</button>
    </form>
</div>
@endsection
