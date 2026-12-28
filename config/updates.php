<?php

return [

    /*
     * Zweig, der eingespielt wird ("php artisan vema:update" bzw. im
     * Plattform-Admin unter „Updates“).
     */
    'branch' => env('UPDATE_BRANCH', 'main'),

    /*
     * Zusätzliche Verzeichnisse für git, npm und composer, getrennt wie in
     * PATH. Cronjobs haben oft einen kürzeren PATH als die Konsole; die
     * Verzeichnisse von Plesk werden automatisch gefunden.
     */
    'path' => env('UPDATE_PATH'),

    /*
     * Höchstdauer eines einzelnen Schritts in Sekunden.
     */
    'step_timeout' => 900,

    /*
     * So viele Minuten vor einem geplanten Update sehen Angemeldete den Hinweis.
     */
    'announce_minutes' => 120,

    /*
     * Wer in den letzten Minuten etwas aufgerufen hat, gilt als gerade aktiv.
     */
    'active_minutes' => 15,

];
