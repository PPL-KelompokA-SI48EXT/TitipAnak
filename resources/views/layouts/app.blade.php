<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'TitipAnak' }} · TitipAnak</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Shell aplikasi setelah login: navbar atas, sidebar kiri, konten, footer. --}}
<body class="min-h-screen bg-paper font-sans text-ink antialiased"
    x-data="{
        sidebarOpen: false,
        collapsed: (() => { try { return localStorage.getItem('sidebar-collapsed') === '1' } catch (e) { return false } })(),
    }"
    x-init="$watch('collapsed', v => { try { localStorage.setItem('sidebar-collapsed', v ? '1' : '0') } catch (e) {} })"
    @keydown.escape.window="sidebarOpen = false">
    <x-navbar />

    <div class="flex">
        <x-sidebar />

        <div class="flex min-h-[calc(100vh-4rem)] min-w-0 flex-1 flex-col">
            <main class="min-w-0 flex-1 px-4 py-8 sm:px-8">
                <div class="mx-auto max-w-5xl">
                    {{ $slot }}
                </div>
            </main>

            <x-footer />
        </div>
    </div>

    @if (config('titipanak.idle_timeout_minutes') > 0)
        <form id="idle-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
            @csrf
        </form>
        <script>
            (() => {
                const batasMs = {{ (int) config('titipanak.idle_timeout_minutes') * 60 * 1000 }};
                let timer;
                const reset = () => {
                    clearTimeout(timer);
                    timer = setTimeout(() => {
                        document.getElementById('idle-logout-form')?.submit();
                    }, batasMs);
                };
                ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((ev) => {
                    window.addEventListener(ev, reset, { passive: true });
                });
                reset();
            })();
        </script>
    @endif
</body>
</html>
