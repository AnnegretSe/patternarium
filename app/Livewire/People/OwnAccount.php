<?php

namespace App\Livewire\People;

use App\Support\CurrentUser;
use App\Support\Login;
use App\Support\Passwords;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Settings → People, ticket 10: every person changes their own name and password
 * (SPEC: Login und Personen). Only while the login is on.
 */
class OwnAccount extends Component
{
    public string $name = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** Result of the last change, announced once. */
    public string $notice = '';

    public function mount(): void
    {
        $this->name = CurrentUser::get()->name;
    }

    public function saveName(): void
    {
        abort_unless(Login::enabled(), 403);
        $me = CurrentUser::get();

        $this->name = trim($this->name);
        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->ignore($me->id)],
        ]);

        $me->forceFill(['name' => $this->name])->save();
        $this->notice = __('people.own.name_saved');
    }

    public function savePassword(): void
    {
        abort_unless(Login::enabled(), 403);
        $me = CurrentUser::get();

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'password' => Passwords::rules(),
        ]);

        if (! Hash::check($this->currentPassword, (string) $me->password)) {
            $this->addError('currentPassword', __('people.own.wrong_password'));

            return;
        }

        $me->forceFill(['password' => $this->password])->save();
        $this->reset('currentPassword', 'password', 'password_confirmation');
        $this->notice = __('people.own.password_saved');
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('people.fields.name'),
            'currentPassword' => __('people.own.current_password'),
            'password' => __('people.reset.password'),
        ];
    }

    public function render(): View
    {
        return view('livewire.people.own-account');
    }
}
