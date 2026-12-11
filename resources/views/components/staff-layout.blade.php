<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff administration · Nexo</title>
    @fonts
    @vite('resources/css/app.css')
</head>
<body class="bg-canvas text-fg font-sans">
    <main class="mx-auto max-w-lg px-5 py-12">
        <header class="mb-8 flex items-center gap-3">
            <span class="text-2xl font-semibold">Nexo</span>
            <span class="border-s border-border ps-3 text-sm text-fg-muted">Staff administration</span>
        </header>
        <section class="rounded-lg border border-border-subtle bg-surface p-6 sm:p-8">
            {{ $slot }}
        </section>
    </main>
</body>
</html>
