@extends('admin.layout')
@section('title', 'My security')
@section('heading', 'My security')

@section('content')
@vite('resources/js/passkey.js')
<div class="max-w-3xl space-y-6">

    @if(session('recovery_codes'))
        <div class="rounded-xl border-2 border-brand-gold bg-white p-5 shadow" role="status">
            <h2 class="text-xl">Save your recovery codes</h2>
            <p class="mt-2 text-sm text-ink-soft">Each code signs you in once if you lose your phone. They are shown only now: store them in a password manager or print them.</p>
            <ul class="mt-3 grid grid-cols-2 gap-1 font-mono text-sm sm:grid-cols-4">@foreach(session('recovery_codes') as $code)<li>{{ $code }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Two-factor authentication</h2>
        <p class="mt-2 text-sm text-ink-soft">Adds a second step at sign-in: a 6-digit code from an app on your phone. Strongly recommended for Administrators.</p>

        @if($user->hasTwoFactor())
            <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-green-100 px-3 py-1 text-sm font-bold text-green-800"><span class="size-2 rounded-full bg-green-600"></span> On since {{ $user->two_factor_confirmed_at->format('j M Y') }}</p>
            <p class="mt-2 text-sm text-ink-soft">{{ count($user->two_factor_recovery_codes ?? []) }} recovery codes left.</p>
            <form method="POST" action="{{ route('admin.security.two-factor.disable') }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf @method('DELETE')
                <x-admin.field name="current_password" label="Your password" type="password" required/>
                <button class="btn btn-outline btn-sm" formaction="{{ route('admin.security.two-factor.codes') }}" name="_method" value="POST">New recovery codes</button>
                <button class="btn btn-outline btn-sm">Turn off two-factor</button>
            </form>
        @elseif($pending)
            <ol class="mt-4 list-decimal space-y-1 pl-5 text-sm">
                <li>Open Google Authenticator, Microsoft Authenticator, 1Password or a similar app.</li>
                <li>Scan this code, or type in the key below it.</li>
                <li>Enter the 6-digit code the app shows.</li>
            </ol>
            <div class="mt-3 w-[200px]">{!! $qr !!}</div>
            <p class="mt-2 break-all font-mono text-sm">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
            <form method="POST" action="{{ route('admin.security.two-factor.confirm') }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="code" class="field-label">6-digit code</label>
                    <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required class="field-input">
                </div>
                <button class="btn btn-primary">Turn on two-factor</button>
            </form>
            @error('code')<p class="field-error mt-2" role="alert">{{ $message }}</p>@enderror
            <form method="POST" action="{{ route('admin.security.two-factor.disable') }}" class="mt-3">
                @csrf @method('DELETE')
                <button class="text-sm underline">Cancel</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.security.two-factor.start') }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <x-admin.field name="current_password" label="Your password" type="password" required/>
                <button class="btn btn-primary">Set up two-factor</button>
            </form>
        @endif
    </div>

    <div class="rounded-xl bg-white p-5 shadow">
        <h2 class="text-xl">Passkeys</h2>
        <p class="mt-2 text-sm text-ink-soft">Sign in with your fingerprint, face or device PIN instead of a password. A passkey counts as two factors, so no code is asked.</p>

        @if($passkeys->isEmpty())
            <p class="mt-4 text-sm text-ink-soft">No passkeys yet.</p>
        @else
            <ul class="mt-4 divide-y divide-gray-200">
                @foreach($passkeys as $passkey)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="font-bold">{{ $passkey->name }}</p>
                            <p class="text-xs text-ink-soft">Added {{ $passkey->created_at->format('j M Y') }} · {{ $passkey->last_used_at ? 'last used '.$passkey->last_used_at->diffForHumans() : 'not used yet' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.security.passkeys.destroy', $passkey->id) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline btn-sm">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <form class="mt-4 flex flex-wrap items-end gap-3" data-passkey-add
              data-options-url="{{ route('admin.security.passkeys.options') }}" data-store-url="{{ route('admin.security.passkeys.store') }}">
            @csrf
            <div>
                <label for="passkey-name" class="field-label">Name this passkey</label>
                <input id="passkey-name" name="name" maxlength="80" placeholder="e.g. Work laptop" class="field-input">
            </div>
            <div>
                <label for="passkey-password" class="field-label">Your password</label>
                <input id="passkey-password" name="current_password" type="password" autocomplete="current-password" required class="field-input">
            </div>
            <button class="btn btn-primary">Add a passkey</button>
        </form>
        <p class="field-error mt-2" role="alert" data-passkey-error hidden></p>
    </div>
</div>
@endsection
