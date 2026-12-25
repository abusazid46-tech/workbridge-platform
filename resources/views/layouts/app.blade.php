<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1F3A">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>@yield('title', config('app.name', 'WorkBridge'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased">
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0B1F3A] text-white font-extrabold text-lg shadow-xs">
                        <span class="text-teal-400">W</span>
                    </span>
                    <div>
                        <span class="text-lg font-extrabold tracking-tight text-[#0B1F3A]">WorkBridge</span>
                        <span class="hidden sm:block text-[11px] font-medium text-slate-500 -mt-1">Jobs &amp; Skilled Services</span>
                    </div>
                </a>

                <nav class="hidden lg:flex items-center gap-6 text-sm font-medium text-slate-700">
                    <a href="{{ route('jobs.index') }}" class="transition hover:text-teal-700 {{ request()->routeIs('jobs.*') ? 'text-[#0B1F3A] font-semibold' : '' }}">Find Jobs</a>
                    <a href="{{ route('workers.index') }}" class="transition hover:text-teal-700 {{ request()->routeIs('workers.*') ? 'text-[#0B1F3A] font-semibold' : '' }}">Find Workers</a>
                    <a href="{{ route('categories.index') }}" class="transition hover:text-teal-700 {{ request()->routeIs('categories.*') ? 'text-[#0B1F3A] font-semibold' : '' }}">Services</a>
                    <a href="{{ route('pages.how-it-works') }}" class="transition hover:text-teal-700 {{ request()->routeIs('pages.how-it-works') ? 'text-[#0B1F3A] font-semibold' : '' }}">How It Works</a>
                    <a href="{{ route('pages.about') }}" class="transition hover:text-teal-700 {{ request()->routeIs('pages.about') ? 'text-[#0B1F3A] font-semibold' : '' }}">About Us</a>
                    <a href="{{ route('pages.contact') }}" class="transition hover:text-teal-700 {{ request()->routeIs('pages.contact') ? 'text-[#0B1F3A] font-semibold' : '' }}">Contact</a>
                </nav>

                <div class="hidden lg:flex items-center gap-3">
                    @auth
                        <a href="{{ route('notifications.index') }}" class="relative rounded-xl p-2 text-slate-600 hover:bg-slate-100" title="Notifications">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                            @if(auth()->user()->unreadNotifications()->count() > 0)
                                <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-teal-600"></span>
                            @endif
                        </a>
                        <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="wb-btn-teal py-2">Dashboard</a>
                        <a href="{{ route('account.settings') }}" class="wb-btn-secondary py-2">{{ Str::limit(auth()->user()->name, 14) }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-xl px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Sign Out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="wb-btn-secondary py-2">Sign In</a>
                        <a href="{{ route('register') }}" class="wb-btn-primary py-2">Register</a>
                    @endauth
                </div>

                <button type="button" data-mobile-menu-toggle class="lg:hidden rounded-xl p-2 text-slate-600 hover:bg-slate-100" aria-label="Toggle menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>

        <div data-mobile-menu class="hidden lg:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-1.5">
            <a href="{{ route('jobs.index') }}" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Find Jobs</a>
            <a href="{{ route('workers.index') }}" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Find Workers</a>
            <a href="{{ route('categories.index') }}" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Services</a>
            <a href="{{ route('pages.how-it-works') }}" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">How It Works</a>
            <a href="{{ route('pages.about') }}" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">About Us</a>
            <a href="{{ route('pages.contact') }}" class="block rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Contact</a>
            <div class="pt-3 border-t border-slate-100 flex gap-2">
                @auth
                    <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="wb-btn-teal flex-1">Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="wb-btn-secondary w-full">Sign Out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="wb-btn-secondary flex-1">Sign In</a>
                    <a href="{{ route('register') }}" class="wb-btn-primary flex-1">Register</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if(session('success'))
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-4">
                <x-alert type="success">{{ session('success') }}</x-alert>
            </div>
        @endif
        @if(session('status'))
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-4">
                <x-alert type="info">{{ session('status') }}</x-alert>
            </div>
        @endif
        @if($errors->any())
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-4">
                <x-alert type="error">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-20 bg-[#071527] text-slate-300">
        @php
            $supportEmail = \App\Models\SystemSetting::getValue('support_email', '');
            $supportPhone = \App\Models\SystemSetting::getValue('support_phone', '');
            $supportAddress = \App\Models\SystemSetting::getValue('support_address', '');
            $footerAbout = \App\Models\SystemSetting::getValue('footer_about', 'A trusted employment and skilled service marketplace uniting verified employers, job seekers, certified technicians, and customers.');
            $socialLinkedin = \App\Models\SystemSetting::getValue('social_linkedin', '');
            $socialTwitter = \App\Models\SystemSetting::getValue('social_twitter', '');
            $socialFacebook = \App\Models\SystemSetting::getValue('social_facebook', '');
        @endphp
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-8">
                <div class="lg:col-span-2">
                    <div class="flex items-center gap-2.5 text-white font-extrabold text-lg">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-600 text-white text-base">W</span>
                        WorkBridge
                    </div>
                    <p class="mt-3 max-w-sm text-sm text-slate-400 leading-relaxed">{{ $footerAbout }}</p>
                    @if($socialLinkedin || $socialTwitter || $socialFacebook)
                        <div class="mt-5 flex flex-wrap items-center gap-2.5 text-xs text-slate-300">
                            @if($socialLinkedin)<a href="{{ $socialLinkedin }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-700 px-3 py-1.5 hover:border-teal-500 hover:text-white transition">LinkedIn</a>@endif
                            @if($socialTwitter)<a href="{{ $socialTwitter }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-700 px-3 py-1.5 hover:border-teal-500 hover:text-white transition">X / Twitter</a>@endif
                            @if($socialFacebook)<a href="{{ $socialFacebook }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-700 px-3 py-1.5 hover:border-teal-500 hover:text-white transition">Facebook</a>@endif
                        </div>
                    @endif
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">Platform</h3>
                    <ul class="mt-3.5 space-y-2.5 text-sm">
                        <li><a href="{{ route('jobs.index') }}" class="hover:text-teal-400 transition">Find Jobs</a></li>
                        <li><a href="{{ route('workers.index') }}" class="hover:text-teal-400 transition">Find Workers</a></li>
                        <li><a href="{{ route('categories.index') }}" class="hover:text-teal-400 transition">Service Categories</a></li>
                        <li><a href="{{ route('pages.how-it-works') }}" class="hover:text-teal-400 transition">How It Works</a></li>
                        <li><a href="{{ route('pages.about') }}" class="hover:text-teal-400 transition">About WorkBridge</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">User Portals</h3>
                    <ul class="mt-3.5 space-y-2.5 text-sm">
                        <li><a href="{{ route('pages.for-job-seekers') }}" class="hover:text-teal-400 transition">For Job Seekers</a></li>
                        <li><a href="{{ route('pages.for-employers') }}" class="hover:text-teal-400 transition">For Employers</a></li>
                        <li><a href="{{ route('pages.for-workers') }}" class="hover:text-teal-400 transition">For Professionals</a></li>
                        <li><a href="{{ route('register', ['role' => 'customer']) }}" class="hover:text-teal-400 transition">Book a Service</a></li>
                        <li><a href="{{ route('pages.faq') }}" class="hover:text-teal-400 transition">FAQ</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">Support &amp; Legal</h3>
                    <ul class="mt-3.5 space-y-2.5 text-sm">
                        <li><a href="{{ route('pages.contact') }}" class="hover:text-teal-400 transition">Contact Us</a></li>
                        <li><a href="{{ route('pages.privacy') }}" class="hover:text-teal-400 transition">Privacy Policy</a></li>
                        <li><a href="{{ route('pages.terms') }}" class="hover:text-teal-400 transition">Terms &amp; Conditions</a></li>
                        <li><a href="{{ route('pages.refund') }}" class="hover:text-teal-400 transition">Refund &amp; Cancellation</a></li>
                        @if($supportEmail)
                            <li class="pt-1 text-xs text-slate-300"><a href="mailto:{{ $supportEmail }}" class="hover:text-teal-400">{{ $supportEmail }}</a></li>
                        @endif
                        @if($supportPhone)
                            <li class="text-xs text-slate-400">{{ $supportPhone }}</li>
                        @endif
                        @if($supportAddress)
                            <li class="text-xs text-slate-400">{{ $supportAddress }}</li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="mt-12 border-t border-slate-800 pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-slate-400">
                <p>&copy; {{ date('Y') }} {{ \App\Models\SystemSetting::getValue('platform_name', 'WorkBridge') }}. All rights reserved.</p>
                <p>Built for verified careers &amp; reliable doorstep services.</p>
            </div>
        </div>
    </footer>
</body>
</html>
