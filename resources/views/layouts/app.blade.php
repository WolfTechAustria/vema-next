<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>{{ $title ?? 'VEMA' }}</title>

    @include('partials.favicon')

    @include('partials.pwa-head', ['forMembers' => request()->routeIs('member.*')])

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    @livewireStyles
</head>


@php
    /*
    |--------------------------------------------------------------------------
    | Aktueller Benutzer
    |--------------------------------------------------------------------------
    |
    | web    = interne VEMA-Benutzer
    | member = Mitgliederportal
    |
    */

    $webUser = auth()->guard('web')->user();
    $memberAccount = auth()->guard('member')->user();

    $isMember = $memberAccount !== null;
    $isInternal = $webUser !== null;

    /*
     * Admin hat den Mitgliederbereich als Mitglied geöffnet: beide Anmeldungen
     * bestehen, die Seite entscheidet, welche Ansicht gilt.
     */
    $impersonatedBy = $isMember && $isInternal
        ? session(\App\Http\Controllers\MemberImpersonationController::SESSION_KEY)
        : null;

    if ($isMember && $isInternal) {
        if (request()->routeIs('member.*')) {
            $isInternal = false;
        } else {
            $isMember = false;
        }
    }

    /*
     * Im Mitgliederbereich gilt das gewählte Profil (Familien mit gemeinsamer
     * E-Mail), sonst das Mitglied des Kontos.
     */
    $portalMember = $isMember
        ? (\App\Models\Member::query()->whereKey(session('active_member_id'))->first() ?? $memberAccount->member)
        : null;

    $avatarUrl = null;
    $avatarInitials = '';

    if ($isMember) {

        $displayName = $portalMember?->full_name
            ?: $memberAccount->email;

        $displaySubline = $memberAccount->email;

        $avatarUrl = app(\App\Services\MemberPhotoService::class)->url($portalMember, 'portal');
        $avatarInitials = $portalMember?->initials() ?: mb_strtoupper(mb_substr($memberAccount->email, 0, 1));

    } elseif ($isInternal) {

        $displayName =
            $webUser->member?->full_name
            ?? $webUser->username
            ?? 'Benutzer';

        $displaySubline =
            $webUser->username
            ?? '';

        $avatarUrl = app(\App\Services\MemberPhotoService::class)->url($webUser->member, 'staff');
        $avatarInitials = $webUser->member?->initials() ?: mb_strtoupper(mb_substr((string) $webUser->username, 0, 1));

    } else {

        $displayName = 'VEMA';
        $displaySubline = '';

    }

    $demoMode = app(\App\Services\DemoMode::class);
    $isDemoActive = $isInternal && $demoMode->isActive();
    $isDemoAvailable = $isInternal && ! $isMember && ! $isDemoActive && $demoMode->isAvailable();
@endphp


<body class="overflow-x-hidden bg-slate-100 text-slate-900">

@includeWhen(config('tenancy.mode') === 'multi', 'partials.update-notice')

@if(app(\App\Services\TenantManager::class)->current()?->rehearsal_email)
    <div class="relative z-50 bg-amber-400 px-4 py-2 text-center text-sm font-medium text-amber-950">
        Probekopie für den Umzug: Änderungen hier gehen verloren, das alte System gilt weiter.
    </div>
@endif

<div
    x-data="{ sidebarOpen: false }"
    class="min-h-screen"
>

    {{-- Mobile Overlay --}}
    <div
        x-show="sidebarOpen"
        x-transition.opacity
        x-cloak
        class="fixed inset-0 z-40 bg-black/50 lg:hidden"
        @click="sidebarOpen = false"
    ></div>


    {{-- Sidebar --}}
    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-64 transform flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >

        {{-- Logo --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 px-6">

            <div>

                <div class="text-xl font-bold tracking-tight text-slate-900">
                    VEMA
                </div>

                <div class="text-xs text-slate-500">

                    @if($isMember)
                        Mitgliederbereich
                    @else
                        Vereinsmanagement
                    @endif

                </div>

            </div>

            <button
                type="button"
                class="-mr-2 rounded-lg p-2 text-xl leading-none text-slate-500 hover:bg-slate-100 lg:hidden"
                @click="sidebarOpen = false"
                aria-label="Navigation schließen"
            >
                ✕
            </button>

        </div>


        {{-- Navigation --}}
        <nav class="flex-1 space-y-1 overflow-y-auto p-4">

            @if($isInternal)

                {{-- =====================================================
                     INTERNE VEMA-NAVIGATION
                ====================================================== --}}

                <a
                    href="{{ route('dashboard') }}"
                    wire:navigate
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('dashboard')
                        ? 'bg-slate-900 text-white'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>▦</span>
                    Dashboard
                </a>


                <a
                    href="{{ route('members.index') }}"
                    wire:navigate
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('members.*')
                        ? 'bg-slate-900 text-white'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>♙</span>
                    Mitglieder

                    @php
                        $pendingApplicationCount = \App\Models\MemberApplication::query()->pending()->count();
                    @endphp

                    @if($pendingApplicationCount > 0)
                        <span class="ml-auto rounded-full bg-amber-400 px-2 py-0.5 text-xs font-semibold text-slate-900" title="Neue Online-Anmeldungen">
                            {{ $pendingApplicationCount }}
                        </span>
                    @endif
                </a>


                @feature('events')
                    <a
                        href="{{ route('events.index') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('events.*')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>◷</span>
                        Termine
                    </a>
                @endfeature


                @feature('duty_plan')
                    <a
                        href="{{ route('duty-plan.index') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('duty-plan.*')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>▤</span>
                        Dienstplan
                    </a>
                @endfeature


                @if(app(\App\Services\TenantManager::class)->current()?->isFederation())
                    <a
                        href="{{ route('federation.clubs') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('federation.*')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>⌂</span>
                        Verbandszentrale
                    </a>
                @endif


                @if(app(\App\Services\TenantManager::class)->current()?->activeFederationIds()->isNotEmpty())
                    <a
                        href="{{ route('federation-inbox') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('federation-inbox')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>✉</span>
                        Verband
                    </a>
                @endif




                @if($webUser?->canManageMembershipFees())
                    <a
                        href="{{ route('membership-fees.index') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('membership-fees.*')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>€</span>
                        Mitgliedsbeiträge
                    </a>
                @endif


                @if($webUser?->hasAnyRole(['admin', 'kassier']))
                    <a
                        href="{{ route('cash-book.index') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('cash-book.*')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>▣</span>
                        Kassabuch
                    </a>
                @endif


                @if($webUser?->hasAnyRole(['admin', 'kassier']) && app(\App\Services\PlanEntitlements::class)->allows(\App\Enums\Feature::Invoices))
                    <a
                        href="{{ route('invoices.index') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('invoices.*', 'invoice-recipients.*', 'invoice-articles.*')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>▧</span>
                        Rechnungen
                    </a>
                @endif


                @if($webUser?->hasAnyRole(['admin', 'zeugwart']) && app(\App\Services\PlanEntitlements::class)->allows(\App\Enums\Feature::Inventory))
                    <a
                        href="{{ route('inventory.index') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('inventory.*')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>▣</span>
                        Material
                    </a>
                @endif


                <div
                    x-data="{
        open: {{ request()->routeIs('circulars.*', 'recipient-groups.*', 'templates.*', 'external-contacts.*', 'skills.*') ? 'true' : 'false' }}
    }"
                    class="space-y-1"
                >

                    <button
                        type="button"
                        @click="open = !open"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium transition
        {{ request()->routeIs('circulars.*', 'recipient-groups.*','templates.*', 'external-contacts.*', 'skills.*')
            ? 'bg-slate-900 text-white'
            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
        <span class="flex items-center gap-3">
            <span>✉</span>
            Kommunikation
        </span>

                        <svg
                            class="h-4 w-4 transition-transform duration-200"
                            :class="open ? 'rotate-180' : ''"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M19 9l-7 7-7-7"
                            />
                        </svg>
                    </button>


                    <div
                        x-show="open"
                        x-collapse
                        x-cloak
                        class="space-y-1 pl-6"
                    >

                        <a
                            href="{{ route('circulars.index') }}"
                            wire:navigate
                            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                            {{ request()->routeIs('circulars.*')
                                ? 'bg-slate-100 text-slate-900'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span>✉</span>
                            Rundschreiben
                        </a>


                        @feature('recipient_groups')
                            <a
                                href="{{ route('recipient-groups.index') }}"
                                wire:navigate
                                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                {{ request()->routeIs('recipient-groups.*')
                                ? 'bg-slate-100 text-slate-900'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <span>♙</span>
                                Empfängergruppen
                            </a>
                        @endfeature

                        @feature('duty_plan')
                            <a
                                href="{{ route('skills.index') }}"
                                wire:navigate
                                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                {{ request()->routeIs('skills.*')
                                ? 'bg-slate-100 text-slate-900'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <span>★</span>
                                Fähigkeiten
                            </a>
                        @endfeature

                        @feature('recipient_groups')
                            <a
                                href="{{ route('external-contacts.index') }}"
                                wire:navigate
                                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                {{ request()->routeIs('external-contacts.*')
                                    ? 'bg-slate-100 text-slate-900'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <span>♙</span>
                                Externe Kontakte
                            </a>
                        @endfeature

                        @feature('templates')
                            <a
                                href="{{ route('templates.index') }}"
                                wire:navigate
                                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                {{ request()->routeIs('templates.*')
                                ? 'bg-slate-100 text-slate-900'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'  }}"
                            >
                                <span>▤</span>
                                Templates
                            </a>
                        @endfeature

                    </div>

                </div>


                @feature('homepage')
                    @if($webUser?->hasAnyRole(['admin', 'homepage']))
                        <div
                            x-data="{ open: {{ request()->routeIs('homepage-admin.*') ? 'true' : 'false' }} }"
                            class="space-y-1"
                        >

                            <button
                                type="button"
                                @click="open = !open"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium transition
                                {{ request()->routeIs('homepage-admin.*')
                                    ? 'bg-slate-900 text-white'
                                    : 'text-slate-700 hover:bg-slate-100' }}"
                            >
                                <span class="flex items-center gap-3">
                                    <span>⌂</span>
                                    Homepage
                                </span>

                                <svg
                                    class="h-4 w-4 transition-transform duration-200"
                                    :class="open ? 'rotate-180' : ''"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-collapse
                                x-cloak
                                class="space-y-1 pl-6"
                            >
                                <a
                                    href="{{ route('homepage-admin.posts.index') }}"
                                    wire:navigate
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                    {{ request()->routeIs('homepage-admin.posts.*')
                                        ? 'bg-slate-100 text-slate-900'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    <span>✎</span>
                                    Beiträge
                                </a>

                                <a
                                    href="{{ route('homepage-admin.mail-posts') }}"
                                    wire:navigate
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                    {{ request()->routeIs('homepage-admin.mail-posts')
                                        ? 'bg-slate-100 text-slate-900'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    <span>✉</span>
                                    Per E-Mail
                                </a>

                                <a
                                    href="{{ route('homepage-admin.pages.index') }}"
                                    wire:navigate
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                    {{ request()->routeIs('homepage-admin.pages.*', 'homepage-admin.about')
                                        ? 'bg-slate-100 text-slate-900'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    <span>▤</span>
                                    Seiten
                                </a>

                                <a
                                    href="{{ route('homepage-admin.content') }}"
                                    wire:navigate
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                    {{ request()->routeIs('homepage-admin.content')
                                        ? 'bg-slate-100 text-slate-900'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    <span>☰</span>
                                    Inhalte
                                </a>

                                <a
                                    href="{{ route('homepage-admin.notices') }}"
                                    wire:navigate
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                    {{ request()->routeIs('homepage-admin.notices')
                                        ? 'bg-slate-100 text-slate-900'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    <span>!</span>
                                    Hinweise
                                </a>

                                <a
                                    href="{{ route('homepage-admin.seo') }}"
                                    wire:navigate
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                    {{ request()->routeIs('homepage-admin.seo')
                                        ? 'bg-slate-100 text-slate-900'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    <span>⌕</span>
                                    Suchmaschinen
                                </a>

                                <a
                                    href="{{ route('homepage-admin.settings') }}"
                                    wire:navigate
                                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                    {{ request()->routeIs('homepage-admin.settings')
                                        ? 'bg-slate-100 text-slate-900'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                >
                                    <span>⚙</span>
                                    Gestaltung
                                </a>
                            </div>

                        </div>
                    @endif
                @endfeature


                <a
                    href="#"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-400"
                >
                    <span>◫</span>
                    Berichte
                </a>

            @elseif($isMember)

                {{-- =====================================================
                     MITGLIEDER-NAVIGATION
                ====================================================== --}}

                <div class="mb-2 px-3 pt-1 text-xs font-semibold uppercase tracking-wide text-slate-400">
                    Mitgliederbereich
                </div>


                <a
                    href="{{ route('member.profile') }}"
                    wire:navigate
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('member.profile')
                        ? 'bg-slate-900 text-white'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>♙</span>
                    Mein Profil
                </a>


                <a
                    href="{{ route('member.fees') }}"
                    wire:navigate
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('member.fees*')
                        ? 'bg-slate-900 text-white'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>€</span>
                    Meine Beiträge
                </a>


                <a
                    href="{{ route('member.circulars') }}"
                    wire:navigate
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('member.circulars*')
                        ? 'bg-slate-900 text-white'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>✉</span>
                    Meine Rundschreiben
                </a>


                <a
                    href="{{ route('member.documents') }}"
                    wire:navigate
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('member.documents*')
                        ? 'bg-slate-900 text-white'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>▤</span>
                    Meine Dokumente
                </a>


                <a
                    href="{{ route('member.duties') }}"
                    wire:navigate
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                    {{ request()->routeIs('member.duties')
                        ? 'bg-slate-900 text-white'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>▤</span>
                    Mein Dienstplan
                </a>


                @feature('inventory')
                    @if($portalMember?->inventoryLoans()->exists())
                        <a
                            href="{{ route('member.inventory') }}"
                            wire:navigate
                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                            {{ request()->routeIs('member.inventory')
                                ? 'bg-slate-900 text-white'
                                : 'text-slate-700 hover:bg-slate-100' }}"
                        >
                            <span>▣</span>
                            Mein Material
                        </a>
                    @endif
                @endfeature

                @feature('events')
                    <a
                        href="{{ route('member.events') }}"
                        wire:navigate
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                        {{ request()->routeIs('member.events')
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>◷</span>
                        Termine
                    </a>
                @endfeature


            @endif

        </nav>


        {{-- Benutzerbereich --}}
        <div class="shrink-0 border-t border-slate-200 p-4">

            <div class="mb-3 flex items-center gap-3 px-3">

                @if($isMember || $isInternal)
                    <x-member-avatar
                        :url="$avatarUrl"
                        :initials="$avatarInitials"
                        :name="$displayName"
                        size="h-9 w-9 text-xs"
                    />
                @endif

                <div class="min-w-0">

                    <div class="truncate text-sm font-semibold text-slate-900">
                        {{ $displayName }}
                    </div>

                    @if($displaySubline)

                        <div class="truncate text-xs text-slate-500">
                            {{ $displaySubline }}
                        </div>

                    @endif

                </div>

            </div>


            @if($isMember)

                {{-- Profil --}}
                <a
                    href="{{ route('member.profile') }}"
                    wire:navigate
                    class="mb-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                >
                    <span>♙</span>
                    Mein Profil
                </a>

                @php
                    $memberProfileCount = 0;

                    if ($isMember && $memberAccount) {
                        $memberProfileCount = \App\Models\Member::query()
                            ->where('active', true)
                            ->whereHas('emails', function ($query) use ($memberAccount) {
                                $query->where('email', $memberAccount->email);
                            })
                            ->count();
                    }
                @endphp

                @if($isMember && $memberProfileCount > 1)

                    <a
                        href="{{ route('member.select-profile') }}"
                        class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m4 6v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m9-10a4 4 0 110-8 4 4 0 010 8zm-6 0a4 4 0 110-8 4 4 0 010 8z"
                            />
                        </svg>

                        Profil wechseln
                    </a>

                @endif


                <a
                    href="{{ route('member.notifications') }}"
                    wire:navigate
                    class="mb-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition
                    {{ request()->routeIs('member.notifications')
                        ? 'bg-slate-100 text-slate-900'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>🔔</span>
                    Benachrichtigungen
                </a>


                @if($impersonatedBy)

                    <form
                        method="POST"
                        action="{{ route('member.impersonation.stop') }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-slate-100"
                        >
                            <span>↩</span>
                            Zurück zur Verwaltung
                        </button>

                    </form>

                @elseif(Route::has('member.logout'))

                    <form
                        method="POST"
                        action="{{ route('member.logout') }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-slate-100"
                        >
                            <span>↪</span>
                            Abmelden
                        </button>

                    </form>

                @endif


            @elseif($isInternal)

                <a
                    href="{{ route('notifications') }}"
                    wire:navigate
                    class="mb-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition
                    {{ request()->routeIs('notifications')
                        ? 'bg-slate-100 text-slate-900'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>🔔</span>
                    Benachrichtigungen
                </a>

                <a
                    href="{{ route('two-factor.setup') }}"
                    wire:navigate
                    class="mb-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition
                    {{ request()->routeIs('two-factor.setup')
                        ? 'bg-slate-100 text-slate-900'
                        : 'text-slate-700 hover:bg-slate-100' }}"
                >
                    <span>🔐</span>
                    Zwei-Faktor-Anmeldung
                </a>

                <a
                    href="{{ route('user-manual') }}"
                    target="_self"
                    rel="noopener"
                    class="mb-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                >
                    <span>📖</span>
                    Anleitung
                </a>

                @if(app(\App\Services\PlatformNewsFeed::class)->isAvailableFor($webUser))
                    @php
                        $unreadNews = app(\App\Services\PlatformNewsFeed::class)->unreadCount($webUser);
                    @endphp

                    <a
                        href="{{ route('news.index') }}"
                        wire:navigate
                        class="mb-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition
                        {{ request()->routeIs('news.*')
                            ? 'bg-slate-100 text-slate-900'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>✦</span>
                        Neuigkeiten

                        @if($unreadNews > 0)
                            <span class="ml-auto rounded-full bg-sky-600 px-2 py-0.5 text-xs font-semibold text-white">{{ $unreadNews }}</span>
                        @endif
                    </a>
                @endif

                @if($webUser?->hasRole('admin'))

                    <a
                        href="{{ route('admin.settings.index') }}"
                        wire:navigate
                        class="mb-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition
                        {{ request()->routeIs('admin.*')
                            ? 'bg-slate-100 text-slate-900'
                            : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <span>⚙</span>
                        Einstellungen
                    </a>

                @endif

                @if($isDemoAvailable)

                    <form
                        method="POST"
                        action="{{ route('demo.enter') }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="mb-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-amber-700 hover:bg-amber-50"
                        >
                            <span>🧪</span>
                            Testmodus starten
                        </button>

                    </form>

                @endif

                <form
                    method="POST"
                    action="{{ route('logout') }}"
                >
                    @csrf

                    <button
                        type="submit"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-slate-100"
                    >
                        <span>↪</span>
                        Abmelden
                    </button>

                </form>

            @endif

        </div>

    </aside>


    {{-- Main Area --}}
    <div class="lg:pl-64">

        {{-- Topbar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">

            <button
                type="button"
                class="-ml-2 mr-2 rounded-lg p-2 text-xl leading-none text-slate-600 hover:bg-slate-100 lg:hidden"
                @click="sidebarOpen = true"
                aria-label="Navigation öffnen"
            >
                ☰
            </button>


            <div class="min-w-0 flex-1">

                <h1 class="truncate text-lg font-semibold">
                    {{ $heading ?? 'VEMA' }}
                </h1>

            </div>


            <div class="flex items-center gap-4">

                @if($isMember)

                    <span class="hidden rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 sm:inline-flex">
                        Mitgliederbereich
                    </span>

                @endif


                <div class="hidden text-sm text-slate-500 sm:block">
                    {{ now()->format('d.m.Y') }}
                </div>

            </div>

        </header>


        @php
            $platformTenant = app(\App\Services\TenantManager::class)->current();
            $supportLoginBy = session(\App\Http\Controllers\Auth\SupportLoginController::SESSION_KEY);
        @endphp

        @if($impersonatedBy && $isMember)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-amber-300 bg-amber-100 px-4 py-2.5 text-sm text-amber-900 sm:px-6 lg:px-8">
                <p class="min-w-0 flex-1">
                    <span class="font-bold">Mitgliederansicht</span>
                    – Sie sehen den Mitgliederbereich als „{{ $portalMember?->full_name ?? $memberAccount->email }}“. Änderungen werden für dieses Mitglied gespeichert.
                </p>

                <form method="POST" action="{{ route('member.impersonation.stop') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-amber-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-800">
                        Zurück zur Verwaltung
                    </button>
                </form>
            </div>
        @endif

        @if($supportLoginBy && $webUser)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-violet-300 bg-violet-100 px-4 py-2.5 text-sm text-violet-900 sm:px-6 lg:px-8">
                <p class="min-w-0 flex-1">
                    <span class="font-bold">Support-Anmeldung</span>
                    – {{ $supportLoginBy }} ist als „{{ $webUser->username }}“ angemeldet.
                </p>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-violet-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-violet-800">
                        Beenden
                    </button>
                </form>
            </div>
        @endif

        @if($platformTenant?->isOnTrial() && $webUser?->hasRole('admin'))
            @php
                $trialDaysLeft = $platformTenant->trialDaysLeft();
            @endphp

            <div class="border-b border-sky-200 bg-sky-50 px-4 py-2 text-sm text-sky-900 sm:px-6 lg:px-8">
                Testphase mit allen Funktionen:
                <strong>{{ $trialDaysLeft === 0 ? 'endet heute' : 'noch '.$trialDaysLeft.' '.($trialDaysLeft === 1 ? 'Tag' : 'Tage') }}</strong>
                (bis {{ $platformTenant->trial_ends_at->format('d.m.Y') }}), danach Paket {{ $platformTenant->plan->label() }}.
                @if(! $platformTenant->liveSubscription() && app(\App\Services\Billing\PlanBilling::class)->isAvailable())
                    <a href="{{ route('admin.settings.billing') }}" wire:navigate class="font-medium underline">Paket buchen</a>
                @else
                    <a href="{{ route('admin.settings.index') }}" wire:navigate class="font-medium underline">Details</a>
                @endif
            </div>
        @endif

        @if($platformTenant?->payment_failed_at && $webUser?->hasRole('admin'))
            <div class="border-b border-red-200 bg-red-50 px-4 py-2 text-sm text-red-900 sm:px-6 lg:px-8">
                Die Abbuchung für euer Paket ist fehlgeschlagen. Bitte bis
                <strong>{{ $platformTenant->paymentGraceEndsAt()->format('d.m.Y') }}</strong> die Zahlungsart prüfen, danach gilt das Paket Starter.
                <a href="{{ route('admin.settings.billing') }}" wire:navigate class="font-medium underline">Zahlungsart prüfen</a>
            </div>
        @endif

        @if($isDemoActive)

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-amber-300 bg-amber-100 px-4 py-2.5 text-sm text-amber-900 sm:px-6 lg:px-8">

                <p class="min-w-0 flex-1">
                    <span class="font-bold">🧪 TESTMODUS</span>
                    – Änderungen betreffen nicht die Live-Daten. Mails gehen nur an dich.
                </p>

                <form
                    method="POST"
                    action="{{ route('demo.leave') }}"
                >
                    @csrf

                    <button
                        type="submit"
                        class="rounded-lg bg-amber-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-800"
                    >
                        Testmodus verlassen
                    </button>

                </form>

            </div>

        @endif


        {{-- Page Content --}}
        <main class="px-3 py-4 sm:p-6 lg:p-8">

            {{ $slot }}

        </main>

    </div>

</div>


@livewireScripts


{{-- Global Loader --}}
<div
    id="global-loader"
    class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/30 backdrop-blur-sm"
>
    <div class="flex items-center gap-3 rounded-xl bg-white px-6 py-4 shadow-xl">

        <svg
            class="h-5 w-5 animate-spin text-slate-700"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
        >
            <circle
                class="opacity-25"
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                stroke-width="4"
            ></circle>

            <path
                class="opacity-75"
                fill="currentColor"
                d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
            ></path>
        </svg>

        <span class="text-sm font-medium text-slate-700">
            Bitte warten …
        </span>

    </div>
</div>


<script>
    document.addEventListener('livewire:init', () => {

        let activeRequests = 0;

        const loader = document.getElementById('global-loader');

        if (!loader) {
            return;
        }

        Livewire.interceptRequest(({ onSend, onFinish }) => {

            onSend(() => {

                activeRequests++;

                loader.classList.remove('hidden');
                loader.classList.add('flex');

            });

            onFinish(() => {

                activeRequests--;

                if (activeRequests <= 0) {

                    activeRequests = 0;

                    loader.classList.add('hidden');
                    loader.classList.remove('flex');

                }

            });

        });

    });
</script>

</body>
</html>
