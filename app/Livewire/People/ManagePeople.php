<?php

namespace App\Livewire\People;

use App\Models\User;
use App\Support\CurrentUser;
use App\Support\Login;
use App\Support\Passwords;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Settings → People, ticket 10: the managing person adds, renames and removes people,
 * resets their passwords and hands the role over (SPEC: Login und Personen). Every
 * action checks the rights on the server; the page only hides what is not allowed.
 */
class ManagePeople extends Component
{
    public string $newName = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    /** Person whose name is being edited. */
    #[Locked]
    public ?int $renaming = null;

    public string $renameName = '';

    /** Person whose password is being reset. */
    #[Locked]
    public ?int $resetting = null;

    public string $resetPassword = '';

    public string $resetPassword_confirmation = '';

    /** Result of the last action, announced once. */
    public string $notice = '';

    public function add(): void
    {
        $this->authorizeManaging();

        $this->newName = trim($this->newName);
        $this->validate([
            'newName' => ['required', 'string', 'max:255', Rule::unique('users', 'name')],
            'newPassword' => Passwords::rules(),
        ]);

        User::create(['name' => $this->newName, 'password' => $this->newPassword]);

        $this->notice = __('people.manage.added', ['name' => $this->newName]);
        $this->reset('newName', 'newPassword', 'newPassword_confirmation');
    }

    public function startRename(int $id): void
    {
        $this->authorizeManaging();

        $person = User::query()->findOrFail($id);
        $this->resetErrorBag();
        $this->renaming = $person->id;
        $this->renameName = $person->name;
    }

    public function rename(): void
    {
        $this->authorizeManaging();
        $person = User::query()->findOrFail($this->renaming);

        $this->renameName = trim($this->renameName);
        $this->validate([
            'renameName' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->ignore($person->id)],
        ]);

        $person->forceFill(['name' => $this->renameName])->save();

        $this->notice = __('people.manage.renamed', ['name' => $person->name]);
        $this->reset('renaming', 'renameName');
    }

    public function startReset(int $id): void
    {
        $this->authorizeManaging();

        $person = User::query()->findOrFail($id);
        $this->resetErrorBag();
        $this->resetting = $person->id;
        $this->reset('resetPassword', 'resetPassword_confirmation');
    }

    public function saveReset(): void
    {
        $this->authorizeManaging();
        $person = User::query()->findOrFail($this->resetting);

        $this->validate(['resetPassword' => Passwords::rules()]);

        $person->forceFill(['password' => $this->resetPassword])->save();

        $this->notice = __('people.reset.done', ['name' => $person->name]);
        $this->reset('resetting', 'resetPassword', 'resetPassword_confirmation');
    }

    public function cancel(): void
    {
        $this->resetErrorBag();
        $this->reset('renaming', 'renameName', 'resetting', 'resetPassword', 'resetPassword_confirmation');
    }

    /**
     * Removes a person: their statuses go with them (cascade), their comments stay and
     * show "former person" (ticket 11). The managing person hands the role over first.
     */
    public function remove(int $id): void
    {
        $this->authorizeManaging();

        $person = User::query()->findOrFail($id);
        abort_if($person->is_manager, 403);

        $name = $person->name;
        DB::transaction(function () use ($person) {
            // Signs the person out everywhere when sessions live in the database.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $person->id)->delete();
            }
            $person->delete();
        });

        $this->notice = __('people.manage.removed', ['name' => $name]);
    }

    /** Hands the managing role to another person; the current one becomes a normal person. */
    public function handOver(int $id): void
    {
        $manager = $this->authorizeManaging();

        $person = User::query()->findOrFail($id);
        abort_if($person->is($manager), 403);

        DB::transaction(function () use ($manager, $person) {
            $manager->forceFill(['is_manager' => false])->save();
            $person->forceFill(['is_manager' => true])->save();
        });

        session()->flash('status', __('people.manage.handed_over', ['name' => $person->name]));
        $this->redirectRoute('settings.people', navigate: true);
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'newName' => __('people.fields.name'),
            'newPassword' => __('people.fields.password'),
            'renameName' => __('people.fields.name'),
            'resetPassword' => __('people.reset.password'),
        ];
    }

    private function authorizeManaging(): User
    {
        $current = CurrentUser::get();
        abort_unless(Login::enabled() && $current->is_manager, 403);

        return $current;
    }

    public function render(): View
    {
        return view('livewire.people.manage-people', [
            'people' => User::query()->orderBy('name')->get(),
            'current' => CurrentUser::get(),
        ]);
    }
}
