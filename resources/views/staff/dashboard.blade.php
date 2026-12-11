<div>
    <h1 class="text-2xl font-semibold">Staff dashboard</h1>
    <p class="mt-4">Signed in as {{ auth('staff')->user()->name }}</p>
    <p class="mt-2 text-fg-muted">Role · {{ ucfirst(auth('staff')->user()->platform_role) }}</p>
    <p class="mt-6 text-sm text-fg-muted">Your staff session expires after two hours of inactivity.</p>
    <form method="post" action="{{ route('filament.admin.auth.logout') }}" class="mt-5">
        @csrf
        <button class="rounded-md border border-border-control px-5 py-3 font-medium hover:bg-subtle">Sign out</button>
    </form>
</div>
