@extends('layouts.guest')

@section('title', 'Masuk — MoCargo')

@section('content')
<div class="max-w-md mx-auto px-5 py-12">
    <div class="bg-white rounded-3xl shadow-xl shadow-orange-100/80 border border-orange-100 p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">Masuk ke MoCargo</h1>
            <p class="text-sm text-slate-500 mt-1">Akses dasbor visibilitas pengiriman Anda</p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Alamat Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kata Sandi</label>
                <input id="password" type="password" name="password" required
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
            </div>
            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-orange-600">
                    Ingat saya
                </label>
                <a href="{{ route('register') }}" class="text-orange-600 font-semibold hover:underline">Buat akun pelanggan</a>
            </div>
            <button type="submit" class="w-full py-3 rounded-xl mocargo-gradient text-white font-bold text-sm shadow-sm hover:opacity-95 transition">
                Masuk
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-orange-100">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Akun Demo Cepat (sandi: <code>password</code>)</div>
            <div class="grid grid-cols-3 gap-2 text-xs">
                <button type="button" onclick="fillDemo('admin@mocargo.test')" class="py-2 px-2 rounded-xl bg-orange-50 text-orange-700 font-semibold hover:bg-orange-100 transition">Admin</button>
                <button type="button" onclick="fillDemo('operator@mocargo.test')" class="py-2 px-2 rounded-xl bg-orange-50 text-orange-700 font-semibold hover:bg-orange-100 transition">Operator</button>
                <button type="button" onclick="fillDemo('customer@mocargo.test')" class="py-2 px-2 rounded-xl bg-orange-50 text-orange-700 font-semibold hover:bg-orange-100 transition">Pelanggan</button>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'password';
}
</script>
@endsection
