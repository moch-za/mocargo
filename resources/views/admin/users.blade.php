@extends('layouts.app')

@section('title', 'Pengguna & Peran — MoCargo')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-extrabold text-slate-900">Pengguna &amp; Kontrol Akses Berbasis Peran (RBAC)</h1>
    <div class="bg-white rounded-2xl border border-orange-100 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-orange-50/70 text-left text-xs font-bold text-orange-800 uppercase">
                <tr>
                    <th class="px-5 py-3">Nama</th>
                    <th class="px-5 py-3">Email</th>
                    <th class="px-5 py-3">Perusahaan</th>
                    <th class="px-5 py-3">Pengiriman</th>
                    <th class="px-5 py-3">Peran (Role)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-orange-50">
                @foreach($users as $u)
                    <tr>
                        <td class="px-5 py-3 font-semibold">{{ $u->name }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $u->email }}</td>
                        <td class="px-5 py-3 text-slate-500">{{ $u->company_name ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $u->shipments_count }}</td>
                        <td class="px-5 py-3">
                            <form method="POST" action="{{ route('admin.users.role', $u) }}" class="flex items-center gap-2">
                                @csrf @method('PATCH')
                                <select name="role" class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-semibold">
                                    @foreach(\App\Models\User::ROLES as $role)
                                        <option value="{{ $role }}" @selected($u->role === $role)>{{ strtoupper($role) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3 py-1 rounded-lg bg-orange-100 text-orange-700 text-xs font-bold">Simpan</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
