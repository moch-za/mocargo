@extends('layouts.app')

@section('title', 'Lokasi & Hub — MoCargo')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Lokasi &amp; Hub Logistik</h1>
        <p class="text-sm text-slate-500">Gunakan pencarian Geocoding Nominatim untuk mengisi koordinat secara otomatis</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-orange-100 shadow-sm space-y-4">
        <div class="flex gap-2 max-w-lg">
            <input id="geocodeQuery" type="text" placeholder="Cari kota atau pelabuhan (mis. Port of Tokyo)" class="flex-1 px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <button type="button" onclick="lookupGeocode()" class="px-4 py-2 rounded-xl bg-orange-100 text-orange-700 font-bold text-sm hover:bg-orange-200">Cari Koordinat</button>
        </div>
        <div id="geocodeStatus" class="text-xs text-slate-500"></div>

        <form method="POST" action="{{ route('locations.store') }}" class="grid sm:grid-cols-4 gap-3 pt-2 border-t border-orange-50">
            @csrf
            <input type="text" name="name" required placeholder="Nama Hub / Pelabuhan" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <input type="text" name="code" required placeholder="Kode (mis. JPTYO)" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <input type="text" name="city" required placeholder="Kota" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <input type="text" name="country" required placeholder="Negara" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <select name="type" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
                @foreach(\App\Models\Location::TYPES as $type)
                    <option value="{{ $type }}">{{ $type }}</option>
                @endforeach
            </select>
            <input id="latInput" type="number" step="0.0000001" name="latitude" required placeholder="Garis Lintang (Latitude)" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <input id="lngInput" type="number" step="0.0000001" name="longitude" required placeholder="Garis Bujur (Longitude)" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            <button type="submit" class="px-4 py-2 rounded-xl mocargo-gradient text-white font-bold text-sm">+ Tambah Lokasi</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-orange-100 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-orange-50/70 text-left text-xs font-bold text-orange-800 uppercase">
                <tr>
                    <th class="px-5 py-3">Nama</th>
                    <th class="px-5 py-3">Kode</th>
                    <th class="px-5 py-3">Kota / Negara</th>
                    <th class="px-5 py-3">Tipe</th>
                    <th class="px-5 py-3">Koordinat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-orange-50">
                @foreach($locations as $loc)
                    <tr>
                        <td class="px-5 py-3 font-semibold">{{ $loc->name }}</td>
                        <td class="px-5 py-3 font-mono text-xs">{{ $loc->code }}</td>
                        <td class="px-5 py-3">{{ $loc->city }}, {{ $loc->country }}</td>
                        <td class="px-5 py-3 text-xs">{{ $loc->type }}</td>
                        <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $loc->latitude }}, {{ $loc->longitude }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function lookupGeocode() {
    const q = document.getElementById('geocodeQuery').value.trim();
    const status = document.getElementById('geocodeStatus');
    if (!q) return;
    status.textContent = 'Mencari koordinat melalui Nominatim OpenStreetMap...';
    try {
        const res = await fetch(`{{ route('locations.geocode') }}?q=${encodeURIComponent(q)}`);
        const data = await res.json();
        if (data.ok && data.results.length > 0) {
            const first = data.results[0];
            document.getElementById('latInput').value = first.latitude;
            document.getElementById('lngInput').value = first.longitude;
            status.textContent = `Ditemukan: ${first.display_name}`;
        } else {
            status.textContent = data.error || 'Hasil tidak ditemukan.';
        }
    } catch (e) {
        status.textContent = 'Permintaan geocoding gagal.';
    }
}
</script>
@endpush
