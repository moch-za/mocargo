<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MoCargo') — Visibilitas &amp; Pelacakan Pengiriman Global</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        .mocargo-gradient {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 55%, #fb923c 100%);
        }
        .mocargo-hero-bg {
            background: radial-gradient(circle at top right, #ffedd5 0%, #fff7ed 40%, #ffffff 100%);
        }
                body {
            -webkit-user-select: none;
            user-select: none;
            -webkit-touch-callout: none;
        }
        input, textarea, [contenteditable="true"], .boleh-salin {
            -webkit-user-select: text;
            user-select: text;
        }
    </style>
</head>
<body class="mocargo-hero-bg min-h-screen text-slate-800 antialiased">
    <header class="border-b border-orange-100 bg-white/80 backdrop-blur sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-5 py-4 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl mocargo-gradient text-white flex items-center justify-center font-extrabold text-lg shadow-sm">M</span>
                <div>
                    <span class="font-bold text-xl tracking-tight text-slate-900">Mo<span class="text-orange-600">Cargo</span></span>
                </div>
            </a>
            <div class="flex items-center gap-3 text-sm font-semibold">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl mocargo-gradient text-white shadow-sm hover:opacity-95 transition">Buka Dasbor</a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl text-orange-700 hover:bg-orange-50 transition">Masuk</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl mocargo-gradient text-white shadow-sm hover:opacity-95 transition">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-orange-100 bg-white/70 mt-16 py-8 text-center text-xs text-slate-500">
        MoCargo &bull; Platform Visibilitas &amp; Pelacakan Pengiriman Global &bull; Dibangun dengan Laravel, MySQL, Leaflet.js &amp; Chart.js
    </footer>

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
