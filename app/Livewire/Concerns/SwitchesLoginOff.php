<?php

namespace App\Livewire\Concerns;

use App\Support\CurrentUser;
use App\Support\Login;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Ticket 13 (SPEC: Login und Personen): the managing person switches the login off and
 * on again. Switching off keeps every person with password, status and settings.
 */
trait SwitchesLoginOff
{
    public string $reenablePassword = '';

    public function disable(): void
    {
        abort_unless(Login::enabled() && CurrentUser::get()->is_manager, 403);

        Login::disable();

        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        session()->flash('status', __('login_switch.disable.done'));

        // A full reload, so the page gets the new session and CSRF token.
        $this->redirectRoute('settings.people');
    }

    /** The managing person already has a password; confirming it switches the login on. */
    public function reenable(): void
    {
        if (! Login::wasEnabledBefore()) {
            return;
        }

        $manager = Login::manager();
        $this->validate(['reenablePassword' => ['required', 'string']], [], [
            'reenablePassword' => __('people.fields.password'),
        ]);

        if (! Hash::check($this->reenablePassword, $manager->password)) {
            $this->reset('reenablePassword');

            throw ValidationException::withMessages([
                'reenablePassword' => __('login_switch.reenable.wrong_password'),
            ]);
        }

        Login::reenable();

        Auth::login($manager, remember: true);
        session()->regenerate();
        session()->flash('status', __('login_switch.reenable.done'));

        $this->redirectRoute('settings.people');
    }
}
