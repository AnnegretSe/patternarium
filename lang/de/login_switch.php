<?php

// Release 2, ticket 13: switching the optional login off and on again.
return [
    'disable' => [
        'title' => 'Login abschalten',
        'intro' => 'Ohne Login öffnet sich die App wieder ohne Anmeldung und läuft als du. Alle anderen Personen bleiben mit Passwort, Status und Einstellungen erhalten und sind wieder da, sobald du den Login erneut einschaltest.',
        'button' => 'Login abschalten …',
        'question' => 'Login wirklich abschalten?',
        'warning' => 'Danach kann jede Person in deinem Netz die App ohne Passwort öffnen.',
        'confirm' => 'Login abschalten',
        'cancel' => 'Abbrechen',
        'done' => 'Der Login ist abgeschaltet. Die App öffnet sich jetzt ohne Anmeldung.',
    ],
    'reenable' => [
        'title' => 'Login wieder einschalten',
        'intro' => 'Der Login war schon einmal an. Alle Personen und ihre Passwörter sind noch da.',
        'password' => 'Passwort von :name',
        'submit' => 'Login einschalten',
        'wrong_password' => 'Das Passwort stimmt nicht.',
        'done' => 'Der Login ist wieder an.',
    ],
];
