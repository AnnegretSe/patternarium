<?php

// Release 2, ticket 13: switching the optional login off and on again.
return [
    'disable' => [
        'title' => 'Switch the login off',
        'intro' => 'Without the login the app opens without signing in again and runs as you. Everyone else is kept with password, status and settings and is back as soon as you switch the login on again.',
        'button' => 'Switch the login off …',
        'question' => 'Really switch the login off?',
        'warning' => 'Afterwards anyone on your network can open the app without a password.',
        'confirm' => 'Switch the login off',
        'cancel' => 'Cancel',
        'done' => 'The login is off. The app now opens without signing in.',
    ],
    'reenable' => [
        'title' => 'Switch the login on again',
        'intro' => 'The login was on before. All people and their passwords are still there.',
        'password' => 'Password of :name',
        'submit' => 'Switch the login on',
        'wrong_password' => 'The password is not correct.',
        'done' => 'The login is on again.',
    ],
];
