/*
 * Hinweis auf Updates für offene Seiten. Fragt regelmäßig nach, ob eines
 * geplant ist; antwortet der Server mit 503, läuft es gerade. Solange wird
 * nichts abgeschickt, damit eingetippte Texte auf der Seite stehen bleiben.
 */
const IDLE_INTERVAL = 60000;
const BUSY_INTERVAL = 10000;

const MESSAGES = {
    soon: 'Gleich wird ein Update eingespielt. Bitte speichere jetzt deine Eingaben.',
    running: 'Das Update läuft gerade. Lass diese Seite offen, deine Eingaben bleiben stehen. Speichern geht in wenigen Minuten wieder.',
    finished: 'Das Update ist fertig. Du kannst wieder speichern. Lade die Seite danach bitte neu.',
};

export function registerUpdateNotice(Alpine) {

    Alpine.data('updateNotice', (url) => ({

        state: null,
        at: null,
        timer: null,

        get message() {
            return this.state === 'planned'
                ? `Um ${this.at} Uhr wird ein Update eingespielt. Bitte speichere vorher deine Eingaben.`
                : (MESSAGES[this.state] ?? '');
        },

        init() {
            this.onRunning = () => this.markRunning();
            this.onSubmit = (event) => {
                if (this.state === 'running') {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            };

            window.addEventListener('vema-update-running', this.onRunning);
            document.addEventListener('submit', this.onSubmit, true);

            this.poll();
        },

        destroy() {
            clearTimeout(this.timer);
            window.removeEventListener('vema-update-running', this.onRunning);
            document.removeEventListener('submit', this.onSubmit, true);
        },

        markRunning() {
            this.state = 'running';
            this.schedule();
        },

        schedule() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.poll(), ['soon', 'running'].includes(this.state) ? BUSY_INTERVAL : IDLE_INTERVAL);
        },

        async poll() {
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });

                if (response.status === 503) {
                    this.state = 'running';
                } else if (response.ok) {
                    this.apply(await response.json());
                }
            } catch {
                // Keine Verbindung: beim nächsten Mal wieder versuchen.
            }

            this.schedule();
        },

        apply({ planned, at }) {
            if (this.state === 'running' || this.state === 'finished') {
                this.state = planned && at ? 'planned' : 'finished';
            } else {
                this.state = planned ? (at ? 'planned' : 'soon') : null;
            }

            this.at = at;
        },

    }));
}

/*
 * Livewire würde bei einem Fehler die Fehlerseite über das Formular legen; der
 * Knopf „Seite neu laden“ darin würde alle Eingaben verwerfen.
 */
document.addEventListener('livewire:init', () => {
    window.Livewire.interceptRequest(({ onError }) => {
        onError(({ response, preventDefault }) => {
            // Die Seite „Updates“ fragt weiter ab, auch wenn VEMA kurz nicht antwortet.
            const isUpdatePage = response.status >= 500 && document.querySelector('[data-update-page]');

            if (response.status === 503 || isUpdatePage) {
                preventDefault();
                window.dispatchEvent(new CustomEvent('vema-update-running'));
            }
        });
    });
});
