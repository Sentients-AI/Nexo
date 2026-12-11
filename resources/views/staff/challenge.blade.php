<x-staff-layout>
    <h1 class="text-2xl font-semibold">{{ $secret ? 'Set up your authenticator' : 'Verify your sign-in' }}</h1>
    @if ($secret)
        <p class="mt-4">Add a time-based account for Nexo in your authenticator app. Enter this setup key and keep it private.</p>
        <code class="mt-3 block break-all rounded-md bg-subtle p-3 font-mono">{{ $secret }}</code>
    @endif
    <p class="mt-4 text-fg-muted">Enter the six-digit code from your app within five minutes.</p>
    <form method="post" action="{{ url('/admin/challenge') }}" class="mt-6 grid gap-5">
        @csrf
        @error('code') <p role="alert" class="text-danger">{{ $message }}</p> @enderror
        <label>Authenticator code
            <input class="mt-2 block w-full rounded-md border border-border-control p-3 font-mono" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
        </label>
        <button class="rounded-md bg-accent p-3 font-medium text-on-accent hover:bg-accent-hover">Verify and sign in</button>
    </form>
    <a class="mt-5 inline-block underline" href="{{ url('/admin/login') }}">Start again</a>
</x-staff-layout>
