@extends('admin.layout')
@section('title', 'Login security')
@section('heading', 'Login security')

@section('content')
<div class="max-w-3xl space-y-6">

    <form method="POST" action="{{ route('admin.login-security.update') }}" class="grid gap-4 rounded-xl bg-white p-5 shadow sm:grid-cols-2">
        @csrf @method('PUT')
        <div class="sm:col-span-2">
            <h2 class="text-xl">Brute-force protection</h2>
            <p class="mt-2 text-sm text-ink-soft">After too many wrong passwords or codes from one IP address the address is locked out. Each repeat doubles the lock (up to 24 hours), and the IP address is emailed to you.</p>
        </div>
        <x-admin.field name="lockout_max_attempts" label="Failed attempts before a lock-out" type="number" :value="$maxAttempts" required help="Counted over 15 minutes. 2 to 20."/>
        <x-admin.field name="lockout_minutes" label="First lock-out (minutes)" type="number" :value="$minutes" required help="1 to 1440."/>
        <x-admin.field name="lockout_alert_emails" label="Send lock-out alerts to" :value="$alertEmails" class="sm:col-span-2"
            help="One or more addresses, separated by commas. Empty = the enquiry notification address (none set: nobody is emailed)."/>
        @unless($recipients)<p class="rounded-lg border border-brand-red bg-red-50 p-3 text-sm font-bold text-brand-red-dark sm:col-span-2" role="alert">No address is set, so nobody is emailed about lock-outs.</p>@endunless
        <div class="sm:col-span-2"><button class="btn btn-primary">Save</button></div>
    </form>

    <div class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Locked out now</h2>
        <p class="mt-1 text-sm text-ink-soft">Your address: <span class="font-mono">{{ $yourIp }}</span></p>
        @if($locked->isEmpty())
            <p class="mt-3 text-sm text-ink-soft">No addresses are locked out.</p>
        @else
            <ul class="mt-3 divide-y divide-gray-200">
                @foreach($locked as $lockout)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="break-all font-mono font-bold">{{ $lockout->ip }}</p>
                            <p class="text-xs text-ink-soft">Until {{ $lockout->locked_until->format('j M, H:i') }} ({{ $lockout->locked_until->diffForHumans() }}){{ $lockout->last_email ? ' · tried '.$lockout->last_email : '' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.login-security.unlock', $lockout) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline btn-sm">Unlock</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Who is protected</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b border-gray-200"><th class="py-2">Name</th><th>Role</th><th>Two-factor</th><th>Passkeys</th></tr></thead>
                <tbody>
                    @foreach($users as $u)
                        <tr class="border-b border-gray-100">
                            <td class="py-2"><a class="underline" href="{{ route('admin.users.edit', $u) }}">{{ $u->name }}</a></td>
                            <td>{{ \App\Models\AdminUser::ROLES[$u->role] ?? $u->role }}</td>
                            <td class="font-bold {{ $u->hasTwoFactor() ? 'text-green-800' : 'text-brand-red-dark' }}">{{ $u->hasTwoFactor() ? 'On' : 'Off' }}</td>
                            <td>{{ $u->passkeys_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
