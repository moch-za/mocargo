<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MoCargo') — Platform Visibilitas & Pelacakan Pengiriman Global</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            200: '#fed7aa',
                            300: '#fdba74',
                            400: '#fb923c',
                            500: '#f97316',
                            600: '#ea580c',
                            700: '#c2410c',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        body {
    -webkit-user-select: none;
    user-select: none;
    -webkit-touch-callout: none;
}
input, textarea, [contenteditable="true"], .boleh-salin {
    -webkit-user-select: text;
    user-select: text;
}
        .mocargo-gradient {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 55%, #fb923c 100%);
        }
        .mocargo-bg {
            background: linear-gradient(180deg, #fff7ed 0%, #ffffff 35%, #fffaf5 100%);
        }
    </style>
</head>
<body class="mocargo-bg min-h-screen text-slate-800 antialiased">
    @php
        $unreadCount = auth()->check() ? auth()->user()->notifications()->whereNull('read_at')->count() : 0;
    @endphp
    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Sidebar -->
        <aside class="lg:w-64 lg:shrink-0 lg:sticky lg:top-0 lg:h-screen lg:self-start bg-white border-b lg:border-b-0 lg:border-r border-orange-100 shadow-sm flex flex-col justify-between">
            <div class="flex flex-col min-h-0 flex-1">
                <div class="mocargo-gradient px-6 py-5 text-white flex items-center justify-between shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center font-extrabold text-lg">M</span>
                        <div>
                            <div class="font-bold text-lg leading-tight tracking-tight">MoCargo</div>
                            <div class="text-[11px] text-orange-100">Visibilitas Pengiriman Global</div>
                        </div>
                    </a>
                </div>

                <nav class="p-4 space-y-1 text-sm font-medium overflow-y-auto flex-1">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                        <span>Dasbor</span>
                    </a>
                    <a href="{{ route('shipments.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('shipments.*') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                        <span>Pengiriman</span>
                    </a>
                    <a href="{{ route('exceptions.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('exceptions.*') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                        <span>Kendala &amp; Exception</span>
                    </a>
                    <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('notifications.*') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                        <span>Notifikasi</span>
                        @if($unreadCount > 0)
                            <span class="px-2 py-0.5 text-xs rounded-full {{ request()->routeIs('notifications.*') ? 'bg-white text-orange-600' : 'bg-orange-100 text-orange-700' }} font-semibold">{{ $unreadCount }}</span>
                        @endif
                    </a>

                    @if(auth()->user()->isAdmin())
                        <div class="pt-4 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-orange-400">Administrasi</div>
                        <a href="{{ route('carriers.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('carriers.*') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                            <span>Karier / Ekspedisi</span>
                        </a>
                        <a href="{{ route('locations.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('locations.*') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                            <span>Lokasi &amp; Hub</span>
                        </a>
                        <a href="{{ route('admin.users') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.users') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                            <span>Pengguna &amp; Peran</span>
                        </a>
                        <a href="{{ route('admin.audit-logs') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.audit-logs') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                            <span>Log Audit</span>
                        </a>
                        <a href="{{ route('admin.settings') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.settings') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-orange-50 hover:text-orange-700' }}">
                            <span>Pengaturan Delay</span>
                        </a>
                    @endif
                </nav>
            </div>

            <div class="p-4 border-t border-orange-100 bg-orange-50/50 shrink-0">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-800 truncate">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-slate-500 truncate">{{ auth()->user()->email }}</div>
                    </div>
                    <span class="px-2 py-0.5 text-[11px] font-bold uppercase rounded-full bg-orange-100 text-orange-700">{{ auth()->user()->role }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-xl text-xs font-semibold text-orange-700 bg-white border border-orange-200 hover:bg-orange-100 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-5 lg:p-8 max-w-7xl w-full mx-auto">
            @if(session('success'))
                <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    <div class="font-semibold mb-1">Mohon periksa kesalahan berikut:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
    <script>
  ['copy', 'cut', 'contextmenu', 'dragstart'].forEach(function (jenis) {
    document.addEventListener(jenis, function (e) {
      const el = e.target.nodeType === 1 ? e.target : e.target.parentElement;
      if (el && el.closest('input, textarea, [contenteditable="true"], .boleh-salin')) return;
      e.preventDefault();
    });
  });
</script>
</body>
</html>
