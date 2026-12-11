<x-staff-layout>
    <h1 class="text-2xl font-semibold">Staff sign in</h1>
    <p class="mt-2 text-fg-muted">Have your authenticator app ready.</p>
    <form method="post" action="{{ url('/admin/login') }}" class="mt-6 grid gap-5">
        @csrf
        @if ($errors->any())
            <p role="alert" class="text-danger">{{ $errors->first() }}</p>
        @endif
        <label>Email address
            <input class="mt-2 block w-full rounded-md border border-border-control p-3" name="email" autocomplete="username" type="email" required>
        </label>
        <label>Password
            <input class="mt-2 block w-full rounded-md border border-border-control p-3" name="password" autocomplete="current-password" type="password" required>
        </label>
        <button class="rounded-md bg-accent p-3 font-medium text-on-accent hover:bg-accent-hover">Continue</button>
    </form>
</x-staff-layout>
