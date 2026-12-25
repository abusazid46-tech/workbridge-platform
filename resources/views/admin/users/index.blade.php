@extends('layouts.dashboard')

@section('page-title', 'User Management')

@section('content')
<div class="flex flex-wrap gap-2">
    <a href="{{ route('admin.users.index') }}" class="{{ !request('role') ? 'wb-btn-primary' : 'wb-btn-secondary' }} text-xs py-2">All Users</a>
    @foreach($roles as $r)
        <a href="{{ route('admin.users.index', ['role' => $r->name]) }}" class="{{ request('role') === $r->name ? 'wb-btn-teal' : 'wb-btn-secondary' }} text-xs py-2">{{ $r->display_name }}</a>
    @endforeach
</div>

<div class="flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex flex-wrap gap-2 flex-1">
        <input name="q" value="{{ request('q') }}" placeholder="Search name, email, phone" class="wb-input max-w-xs">
        <select name="role" class="wb-input max-w-44">
            <option value="">All Roles</option>
            @foreach($roles as $role)
                <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>{{ $role->display_name }}</option>
            @endforeach
        </select>
        <select name="status" class="wb-input max-w-40">
            <option value="">All Statuses</option>
            @foreach(['active', 'pending', 'suspended', 'deactivated'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button type="submit" class="wb-btn-primary">Filter</button>
    </form>
    <a href="{{ route('admin.users.export') }}" class="wb-btn-secondary text-xs">Export CSV</a>
</div>

<div class="wb-card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
                <th class="px-4 py-3">User</th>
                <th class="px-4 py-3">Role</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Joined</th>
                <th class="px-4 py-3 text-right">Update Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($users as $user)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $user->name }}</div>
                        <div class="text-xs text-slate-500">{{ $user->email }} &bull; {{ $user->phone }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $user->roles->pluck('display_name')->implode(', ') }}</td>
                    <td class="px-4 py-3"><x-status-badge :status="$user->status" /></td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $user->created_at?->format('d M Y') }}</td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('admin.users.status', $user) }}" class="inline-flex gap-2" data-confirm="Change user status?">
                            @csrf @method('PATCH')
                            <select name="status" class="wb-input text-xs py-1">
                                @foreach(['active', 'pending', 'suspended', 'deactivated'] as $st)
                                    <option value="{{ $st }}" {{ $user->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="wb-btn-secondary text-xs py-1 px-2.5">Save</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div>{{ $users->links() }}</div>
@endsection
