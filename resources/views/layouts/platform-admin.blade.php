<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        {{ $title ?? 'Plattform-Admin | VEMA' }}
    </title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="min-h-screen bg-slate-100 text-slate-900">

<header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
        <div class="flex flex-wrap items-center gap-5">
            <a href="{{ route('central.admin.tenants') }}" wire:navigate class="font-bold tracking-tight">
                VEMA · Plattform-Admin
            </a>

            <nav class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                <a href="{{ route('central.admin.tenants') }}" wire:navigate @class(['hover:text-slate-900', 'font-semibold text-slate-900' => request()->routeIs('central.admin.tenants*'), 'text-slate-500' => ! request()->routeIs('central.admin.tenants*')])>Vereine</a>
                <a href="{{ route('central.admin.plans') }}" wire:navigate @class(['hover:text-slate-900', 'font-semibold text-slate-900' => request()->routeIs('central.admin.plans'), 'text-slate-500' => ! request()->routeIs('central.admin.plans')])>Pakete</a>
                <a href="{{ route('central.admin.news') }}" wire:navigate @class(['hover:text-slate-900', 'font-semibold text-slate-900' => request()->routeIs('central.admin.news'), 'text-slate-500' => ! request()->routeIs('central.admin.news')])>Neuigkeiten</a>
                @php($openWithdrawals = \App\Models\ContractWithdrawal::query()->whereNull('processed_at')->count())
                <a href="{{ route('central.admin.withdrawals') }}" wire:navigate @class(['hover:text-slate-900', 'font-semibold text-slate-900' => request()->routeIs('central.admin.withdrawals'), 'text-slate-500' => ! request()->routeIs('central.admin.withdrawals')])>Widerrufe @if($openWithdrawals > 0)<span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800">{{ $openWithdrawals }}</span>@endif</a>
                @php($openProblems = \App\Models\PlatformProblem::query()->open()->count())
                <a href="{{ route('central.admin.problems') }}" wire:navigate @class(['hover:text-slate-900', 'font-semibold text-slate-900' => request()->routeIs('central.admin.problems'), 'text-slate-500' => ! request()->routeIs('central.admin.problems')])>Probleme @if($openProblems > 0)<span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800">{{ $openProblems }}</span>@endif</a>
                <a href="{{ route('central.admin.updates') }}" wire:navigate @class(['hover:text-slate-900', 'font-semibold text-slate-900' => request()->routeIs('central.admin.updates'), 'text-slate-500' => ! request()->routeIs('central.admin.updates')])>Updates</a>
            </nav>
        </div>

        <div class="flex items-center gap-3 text-sm">
            <a href="{{ route('central.admin.account') }}" wire:navigate class="text-slate-500 hover:text-slate-800 hover:underline">{{ auth('platform')->user()?->name }}</a>

            <form method="POST" action="{{ route('central.admin.logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50">
                    Abmelden
                </button>
            </form>
        </div>
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 py-6">
    {{ $slot }}
</main>

</body>

</html>
