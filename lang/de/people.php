<?php

return [
    'title' => 'Personen',
    'settings_hint' => 'Login einschalten, damit mehrere Personen die Sammlung mit eigenem Status nutzen.',
    'settings_hint_enabled' => 'Der Login ist eingeschaltet.',
    'fields' => [
        'name' => 'Name',
        'password' => 'Passwort',
        'password_confirmation' => 'Passwort wiederholen',
    ],
    'enable' => [
        'title' => 'Login einschalten',
        'intro' => 'Ohne Login öffnet jede Person im Netz die App ohne Passwort. Mit Login meldet sich jede Person an und hat ihren eigenen Status; die Sammlung bleibt gemeinsam.',
        'you_manage' => 'Du wirst die verwaltende Person: Nur du legst später weitere Personen an.',
        'password_hint' => 'Mindestens :min Zeichen.',
        'submit' => 'Login einschalten',
        'done' => 'Der Login ist eingeschaltet. Du bist angemeldet.',
    ],
    'list' => [
        'title' => 'Personen',
        'enabled' => 'Der Login ist eingeschaltet. Diese Personen können sich anmelden:',
        'manager' => 'verwaltende Person',
        'you' => 'du',
    ],
    'reset' => [
        'password' => 'Neues Passwort',
        'confirm' => 'Neues Passwort wiederholen',
        'unknown' => 'Es gibt keine Person mit dem Namen „:name“.',
        'done' => 'Das Passwort von :name ist geändert.',
    ],
];
