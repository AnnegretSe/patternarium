<?php

namespace App\Livewire;

use App\Livewire\Concerns\SwitchesLoginOff;
use App\Models\User;
use App\Support\CurrentUser;
use App\Support\Login;
use App\Support\Passwords;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Settings → People (release 2, SPEC: Login und Personen). Ticket 09 switches the login
 * on; managing people (10) and switching it off (13) are added as further sections.
 */
class People extends Component
{
    use SwitchesLoginOff;

    public string $name = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** The default person gets a name and password; this switches the login on. */
    public function enable(): void
    {
        // Ticket 13: after switching off, the managing person keeps their password and uses reenable().
        if (Login::enabled() || Login::wasEnabledBefore()) {
            return;
        }

        $manager = Login::manager();

        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->ignore($manager->id)],
            'password' => Passwords::rules(),
        ]);

        Login::enable($manager, trim($this->name), $this->password);

        Auth::login($manager, remember: true);
        session()->regenerate();
        session()->flash('status', __('people.enable.done'));

        // A full reload, so the page gets the new session and CSRF token.
        $this->redirectRoute('settings.people');
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('people.fields.name'),
            'password' => __('people.fields.password'),
        ];
    }

    public function render(): View
    {
        $enabled = Login::enabled();

        return view('livewire.people', [
            'loginEnabled' => $enabled,
            'loginWasEnabled' => Login::wasEnabledBefore(),
            'people' => $enabled ? User::query()->orderBy('name')->get() : collect(),
            'current' => CurrentUser::get(),
        ])->title(__('people.title'));
    }
}
