<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>@yield('title', 'Dashboard') — WorkBridge</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
@php
    $user = auth()->user();
    $role = $user->primaryRoleName();
    $unreadCount = $user->unreadNotifications()->count();
@endphp
<div class="min-h-screen flex flex-col lg:flex-row">
    <aside data-sidebar class="hidden lg:flex lg:w-68 lg:flex-col bg-[#071527] text-slate-200 shrink-0">
        <div class="flex h-16 items-center justify-between px-5 border-b border-slate-800/80">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-white font-extrabold">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-600 text-sm">W</span>
                <span>WorkBridge</span>
            </a>
            <span class="rounded-lg bg-slate-800 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-teal-300">{{ str_replace('_', ' ', $role) }}</span>
        </div>

        <nav class="flex-1 px-3 py-5 space-y-1 text-sm overflow-y-auto">
            @if($role === \App\Models\Role::SUPER_ADMIN)
                <a href="{{ route('admin.dashboard') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.dashboard') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Overview</a>
                <a href="{{ route('admin.users.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.users.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Users &amp; Roles</a>
                <a href="{{ route('admin.verifications.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.verifications.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Verifications</a>
                <a href="{{ route('admin.categories.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.categories.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Service Categories &amp; Images</a>
                <a href="{{ route('admin.jobs.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.jobs.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Jobs &amp; Applications</a>
                <a href="{{ route('admin.bookings.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.bookings.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Bookings &amp; Allocation</a>
                <a href="{{ route('admin.availability.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.availability.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Availability &amp; Areas</a>
                <a href="{{ route('admin.payments.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.payments.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Payments &amp; Receipts</a>
                <a href="{{ route('admin.reports.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.reports.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Reports &amp; Analytics</a>
                <a href="{{ route('admin.settings.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('admin.settings.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">CMS, Reviews, Settings &amp; Logs</a>
            @elseif($role === \App\Models\Role::JOB_SEEKER)
                <a href="{{ route('job-seeker.dashboard') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('job-seeker.dashboard') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Dashboard</a>
                <a href="{{ route('job-seeker.profile.edit') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('job-seeker.profile.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Resume &amp; Profile</a>
                <a href="{{ route('job-seeker.applications.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('job-seeker.applications.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">My Applications</a>
                <a href="{{ route('job-seeker.saved-jobs.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('job-seeker.saved-jobs.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Saved Jobs</a>
                <a href="{{ route('jobs.index') }}" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-800/70">Browse Jobs</a>
            @elseif($role === \App\Models\Role::EMPLOYER)
                <a href="{{ route('employer.dashboard') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('employer.dashboard') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Dashboard</a>
                <a href="{{ route('employer.profile.edit') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('employer.profile.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Company Profile</a>
                <a href="{{ route('employer.jobs.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('employer.jobs.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">My Job Vacancies</a>
                <a href="{{ route('employer.applicants.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('employer.applicants.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Applicants</a>
                <a href="{{ route('employer.candidates.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('employer.candidates.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Search Candidates</a>
            @elseif($role === \App\Models\Role::WORKER)
                <a href="{{ route('worker.dashboard') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('worker.dashboard') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Dashboard</a>
                <a href="{{ route('worker.profile.edit') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('worker.profile.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Profile &amp; Availability</a>
                <a href="{{ route('worker.bookings.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('worker.bookings.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Service Requests &amp; Jobs</a>
                <a href="{{ route('worker.earnings.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('worker.earnings.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Earnings</a>
            @else
                <a href="{{ route('customer.dashboard') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('customer.dashboard') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Dashboard</a>
                <a href="{{ route('customer.bookings.create') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('customer.bookings.create') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Book a Service</a>
                <a href="{{ route('customer.bookings.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('customer.bookings.index') || request()->routeIs('customer.bookings.show') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">My Bookings</a>
                <a href="{{ route('customer.addresses.index') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('customer.addresses.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Saved Addresses</a>
                <a href="{{ route('workers.index') }}" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-800/70">Browse Professionals</a>
            @endif

            <div class="pt-4 mt-4 border-t border-slate-800/80 space-y-1">
                <a href="{{ route('notifications.index') }}" class="flex items-center justify-between rounded-xl px-3.5 py-2.5 {{ request()->routeIs('notifications.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">
                    <span>Notifications</span>
                    @if($unreadCount > 0)
                        <span class="rounded-full bg-emerald-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $unreadCount }}</span>
                    @endif
                </a>
                <a href="{{ route('account.settings') }}" class="block rounded-xl px-3.5 py-2.5 {{ request()->routeIs('account.*') ? 'bg-teal-600 text-white font-semibold' : 'hover:bg-slate-800/70' }}">Account Settings</a>
                <a href="{{ route('home') }}" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-800/70">Public Marketplace</a>
            </div>
        </nav>

        <div class="p-4 border-t border-slate-800/80">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full rounded-xl bg-slate-800/80 px-3.5 py-2.5 text-left text-sm font-medium text-slate-200 hover:bg-slate-700 transition">Sign Out</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 backdrop-blur px-4 sm:px-6">
            <div class="flex items-center gap-3">
                <button type="button" data-sidebar-toggle class="lg:hidden rounded-xl p-2 text-slate-600 hover:bg-slate-100" aria-label="Toggle sidebar">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="text-lg font-extrabold text-[#0B1F3A] truncate">@yield('page-title', 'Portal')</h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('notifications.index') }}" class="relative rounded-xl p-2 text-slate-600 hover:bg-slate-100">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                    @if($unreadCount > 0)
                        <span class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-teal-600"></span>
                    @endif
                </a>
                <span class="hidden sm:inline text-sm font-semibold text-slate-700">{{ $user->name }}</span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6">
            @if(session('success'))
                <x-alert type="success">{{ session('success') }}</x-alert>
            @endif
            @if($errors->any())
                <x-alert type="error">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
