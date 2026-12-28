{{-- Hinweis auf ein geplantes oder laufendes Update (resources/js/update-notice.js) --}}
<div
    x-data="updateNotice(@js(route('update-notice', absolute: false)))"
    x-show="message"
    x-cloak
    role="status"
    class="fixed inset-x-0 top-0 z-[70] border-b px-4 py-3 text-center text-sm font-medium shadow-lg"
    :class="state === 'finished' ? 'border-emerald-300 bg-emerald-100 text-emerald-900' : 'border-amber-300 bg-amber-100 text-amber-900'"
>
    <span x-text="message"></span>
</div>
