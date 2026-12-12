<?php

return [
    'title' => 'People',
    'settings_hint' => 'Switch the login on so several people can use the collection, each with their own status.',
    'settings_hint_enabled' => 'The login is on.',
    'fields' => [
        'name' => 'Name',
        'password' => 'Password',
        'password_confirmation' => 'Repeat password',
    ],
    'enable' => [
        'title' => 'Switch the login on',
        'intro' => 'Without a login anyone on the network opens the app without a password. With the login everyone signs in and has their own status; the collection stays shared.',
        'you_manage' => 'You become the managing person: only you add further people later.',
        'password_hint' => 'At least :min characters.',
        'submit' => 'Switch the login on',
        'done' => 'The login is on. You are signed in.',
    ],
    'list' => [
        'title' => 'People',
        'enabled' => 'The login is on. These people can sign in:',
        'manager' => 'managing person',
        'you' => 'you',
    ],
    'reset' => [
        'password' => 'New password',
        'confirm' => 'Repeat the new password',
        'unknown' => 'There is no person named “:name”.',
        'done' => 'The password of :name has been changed.',
    ],
];
