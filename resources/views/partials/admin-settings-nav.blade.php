<div class="flex gap-1 overflow-x-auto border-b border-slate-200">

    <a
        href="{{ route('admin.settings.index') }}"
        wire:navigate
        class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
        {{ request()->routeIs('admin.settings.index')
            ? 'border-slate-900 text-slate-900'
            : 'border-transparent text-slate-500 hover:text-slate-800' }}"
    >
        Vereinseinstellungen
    </a>

    @feature('templates')
        <a
            href="{{ route('admin.settings.documents') }}"
            wire:navigate
            class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
            {{ request()->routeIs('admin.settings.documents')
                ? 'border-slate-900 text-slate-900'
                : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Briefpapier & E-Mail
        </a>
    @endfeature

    <a
        href="{{ route('admin.settings.board-functions') }}"
        wire:navigate
        class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
        {{ request()->routeIs('admin.settings.board-functions')
            ? 'border-slate-900 text-slate-900'
            : 'border-transparent text-slate-500 hover:text-slate-800' }}"
    >
        Vorstandsfunktionen
    </a>

    @feature('member_fields')
        <a
            href="{{ route('admin.settings.member-fields') }}"
            wire:navigate
            class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
            {{ request()->routeIs('admin.settings.member-fields')
                ? 'border-slate-900 text-slate-900'
                : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Mitgliederfelder
        </a>
    @endfeature

    <a
        href="{{ route('admin.settings.application') }}"
        wire:navigate
        class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
        {{ request()->routeIs('admin.settings.application')
            ? 'border-slate-900 text-slate-900'
            : 'border-transparent text-slate-500 hover:text-slate-800' }}"
    >
        Online-Anmeldung
    </a>

    @feature('sepa_direct_debit')
        <a
            href="{{ route('admin.settings.sepa') }}"
            wire:navigate
            class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
            {{ request()->routeIs('admin.settings.sepa')
                ? 'border-slate-900 text-slate-900'
                : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            SEPA-Lastschrift
        </a>
    @endfeature

    @if(app(\App\Services\Billing\PlanBilling::class)->isAvailable())
        <a
            href="{{ route('admin.settings.billing') }}"
            wire:navigate
            class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
            {{ request()->routeIs('admin.settings.billing')
                ? 'border-slate-900 text-slate-900'
                : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Paket &amp; Bezahlung
        </a>
    @endif

    @if(app(\App\Services\TenantManager::class)->current())
        <a
            href="{{ route('admin.settings.federations') }}"
            wire:navigate
            class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
            {{ request()->routeIs('admin.settings.federations')
                ? 'border-slate-900 text-slate-900'
                : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Verbände
        </a>
    @endif

    <a
        href="{{ route('admin.users.index') }}"
        wire:navigate
        class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
        {{ request()->routeIs('admin.users.*')
            ? 'border-slate-900 text-slate-900'
            : 'border-transparent text-slate-500 hover:text-slate-800' }}"
    >
        Benutzerverwaltung
    </a>

    @feature('activity_log')
        <a
            href="{{ route('admin.activity-log.index') }}"
            wire:navigate
            class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
            {{ request()->routeIs('admin.activity-log.*')
                ? 'border-slate-900 text-slate-900'
                : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Aktivitätsprotokoll
        </a>
    @endfeature

    @if(app(\App\Services\TenantManager::class)->current())
        <a
            href="{{ route('admin.settings.delete-club') }}"
            wire:navigate
            class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition
            {{ request()->routeIs('admin.settings.delete-club')
                ? 'border-slate-900 text-slate-900'
                : 'border-transparent text-slate-500 hover:text-slate-800' }}"
        >
            Verein löschen
        </a>
    @endif

</div>
