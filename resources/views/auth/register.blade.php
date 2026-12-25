@extends('layouts.app')

@section('title', 'Create Account — WorkBridge')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-10 sm:py-14">
    <div class="wb-card p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900">Create your WorkBridge account</h1>
        <p class="mt-1 text-sm text-slate-600">Choose your account role to get started with jobs or skilled services.</p>

        <form method="POST" action="{{ route('register.submit') }}" class="mt-6 space-y-5" id="register-form">
            @csrf
            <div>
                <label class="wb-label">Account Type</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @php
                        $roles = [
                            'job_seeker' => ['Job Seeker', 'Find vacancies & apply'],
                            'employer' => ['Employer / Recruiter', 'Publish jobs & hire'],
                            'worker' => ['Worker / Technician', 'Offer skilled services'],
                            'customer' => ['Customer', 'Book verified workers'],
                        ];
                        $activeRole = old('role', $selectedRole);
                    @endphp
                    @foreach($roles as $key => [$label, $desc])
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3.5 transition hover:border-indigo-400 {{ $activeRole === $key ? 'border-indigo-600 bg-indigo-50/40' : 'border-slate-200' }}">
                            <input type="radio" name="role" value="{{ $key }}" class="mt-1 text-indigo-600" {{ $activeRole === $key ? 'checked' : '' }} data-role-radio>
                            <span>
                                <span class="block text-sm font-semibold text-slate-900">{{ $label }}</span>
                                <span class="block text-xs text-slate-500">{{ $desc }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="wb-label">Full Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="wb-input">
                </div>
                <div>
                    <label for="phone" class="wb-label">Phone Number</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required class="wb-input">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="wb-label">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="wb-input">
                </div>
                <div>
                    <label for="city" class="wb-label">City</label>
                    <input id="city" name="city" type="text" value="{{ old('city') }}" placeholder="e.g., Guwahati" class="wb-input">
                </div>
            </div>

            <div id="employer-fields" class="hidden">
                <label for="company_name" class="wb-label">Company / Organisation Name</label>
                <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" class="wb-input">
            </div>

            <div id="worker-fields" class="hidden">
                <label for="service_category_id" class="wb-label">Primary Service Category</label>
                <select id="service_category_id" name="service_category_id" class="wb-input">
                    <option value="">Select category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('service_category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="wb-label">Password (min 8 chars, letters + numbers)</label>
                    <input id="password" name="password" type="password" required class="wb-input">
                </div>
                <div>
                    <label for="password_confirmation" class="wb-label">Confirm Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="wb-input">
                </div>
            </div>

            <label class="flex items-start gap-2.5 text-sm text-slate-600">
                <input type="checkbox" name="terms" value="1" required class="mt-1 rounded border-slate-300 text-indigo-600">
                <span>I agree to the <a href="{{ route('pages.terms') }}" class="text-indigo-600 hover:underline">Terms &amp; Conditions</a> and <a href="{{ route('pages.privacy') }}" class="text-indigo-600 hover:underline">Privacy Policy</a>.</span>
            </label>

            <button type="submit" class="wb-btn-primary w-full">Create Account</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const radios = document.querySelectorAll('[data-role-radio]');
    const employerFields = document.getElementById('employer-fields');
    const workerFields = document.getElementById('worker-fields');
    function syncRoleFields() {
        const checked = document.querySelector('[data-role-radio]:checked')?.value;
        employerFields.classList.toggle('hidden', checked !== 'employer');
        workerFields.classList.toggle('hidden', checked !== 'worker');
    }
    radios.forEach(r => r.addEventListener('change', syncRoleFields));
    syncRoleFields();
});
</script>
@endsection
