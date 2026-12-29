<?php

return [

    /*
     * Server, die Aufrufe für eigene Domains von Vereinen an diese Installation
     * weiterreichen (kommagetrennte IP-Adressen). Nur ihnen glaubt VEMA die
     * ursprüngliche Domain und die Adresse des Besuchers (X-Forwarded-*).
     */
    'proxies' => env('TRUSTED_PROXIES'),

];
