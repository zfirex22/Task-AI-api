<?php

// Configurazione CORS: quali origini (siti) possono chiamare l'API dal browser.
// Le nostre rotte non hanno il prefisso /api (apiPrefix: '' in bootstrap/app.php),
// quindi 'paths' deve coprire tutti i percorsi, non solo 'api/*' come nel default.

return [

    'paths' => ['*'],

    'allowed_methods' => ['*'],

    // In sviluppo il client React gira su http://localhost:5173.
    // In produzione qui va l'indirizzo esatto del frontend, non l'asterisco.
    'allowed_origins' => [env('FRONTEND_URL', 'https://task-client-xi.vercel.app')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
