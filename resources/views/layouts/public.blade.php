<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'DPCRIS') · Digital Postal and Courier Regulatory Information System</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#0f172a">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-800 antialiased">
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-slate-900">
            <span class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-600 text-sm font-bold text-white">DP</span>
            <span class="leading-tight">DPCRIS
                <span class="block text-[10px] font-semibold uppercase tracking-widest text-slate-500">MACRA · Malawi</span>
            </span>
        </a>
        <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
            <a href="{{ route('portal.track') }}" class="hover:text-indigo-600">Track</a>
            <a href="{{ route('portal.send') }}" class="hover:text-indigo-600">Send</a>
            <a href="{{ route('portal.service_points') }}" class="hover:text-indigo-600">Service points</a>
            <a href="{{ route('merchant.register') }}" class="hover:text-indigo-600">For merchants</a>
            <a href="{{ route('portal.chat') }}" class="hover:text-indigo-600">Assistant</a>
            <a href="{{ route('portal.complaints') }}" class="hover:text-indigo-600">Complaints</a>
            <a href="{{ route('portal.api_docs') }}" class="hover:text-indigo-600">API docs</a>
            <a href="{{ route('portal.privacy') }}" class="hover:text-indigo-600">Privacy</a>
        </nav>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('portal.language') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ app()->getLocale() === 'ny' ? 'en' : 'ny' }}">
                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-100">{{ app()->getLocale() === 'ny' ? 'EN' : 'NY' }}</button>
            </form>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-500">Dashboard</a>
            @else
                <a href="{{ route('customer.register') }}" class="hidden rounded-lg px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-100 sm:inline">Create account</a>
                <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">Sign in</a>
            @endauth
        </div>
    </div>
    <div class="flex gap-4 overflow-x-auto border-t border-slate-100 px-4 py-2 text-xs font-medium text-slate-600 md:hidden">
        <a href="{{ route('portal.track') }}" class="whitespace-nowrap">Track</a>
        <a href="{{ route('portal.send') }}" class="whitespace-nowrap">Send</a>
        <a href="{{ route('portal.service_points') }}" class="whitespace-nowrap">Service points</a>
        <a href="{{ route('portal.chat') }}" class="whitespace-nowrap">Assistant</a>
        <a href="{{ route('portal.complaints') }}" class="whitespace-nowrap">Complaints</a>
        <a href="{{ route('portal.api_docs') }}" class="whitespace-nowrap">API docs</a>
        <a href="{{ route('portal.privacy') }}" class="whitespace-nowrap">Privacy</a>
    </div>
</header>

<main class="flex-1">
    @if (session('status') || $errors->any())
        <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6">
            @include('partials.flash')
        </div>
    @endif
    @yield('content')
</main>

<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <p>Digital Postal and Courier Regulatory Information System (DPCRIS) · Malawi Communications Regulatory Authority.</p>
    </div>
</footer>

@stack('scripts')
</body>
</html>
