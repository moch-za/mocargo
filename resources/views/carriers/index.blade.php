@extends('layouts.app')

@section('title', 'Karier / Ekspedisi — MoCargo')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-extrabold text-slate-900">Manajemen Karier / Ekspedisi</h1>

    <form method="POST" action="{{ route('carriers.store') }}" class="bg-white rounded-2xl p-5 border border-orange-100 shadow-sm grid sm:grid-cols-6 gap-3">
        @csrf
        <input type="text" name="name" required placeholder="Nama Karier" class="px-3 py-2 rounded-xl border border-slate-200 text-sm sm:col-span-2">
        <input type="text" name="code" required placeholder="Kode (mis. MAEU)" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
        <select name="service_type" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            @foreach(\App\Models\Carrier::SERVICE_TYPES as $st)
                <option value="{{ $st }}">{{ $st }}</option>
            @endforeach
        </select>
        <input type="email" name="contact_email" placeholder="Email Kontak" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
        <button type="submit" class="px-4 py-2 rounded-xl mocargo-gradient text-white font-bold text-sm">+ Tambah Karier</button>
    </form>

    <div class="bg-white rounded-2xl border border-orange-100 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-orange-50/70 text-left text-xs font-bold text-orange-800 uppercase">
                <tr>
                    <th class="px-5 py-3">Nama</th>
                    <th class="px-5 py-3">Kode</th>
                    <th class="px-5 py-3">Layanan</th>
                    <th class="px-5 py-3">Pengiriman</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-orange-50">
                @foreach($carriers as $carrier)
                    <tr>
                        <td class="px-5 py-3 font-semibold">{{ $carrier->name }}</td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $carrier->code }}</td>
                        <td class="px-5 py-3 text-xs">{{ $carrier->service_type }}</td>
                        <td class="px-5 py-3">{{ $carrier->shipments_count }}</td>
                        <td class="px-5 py-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $carrier->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $carrier->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <form method="POST" action="{{ route('carriers.toggle', $carrier) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="text-xs font-semibold text-orange-600 hover:underline">Ubah Status</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
