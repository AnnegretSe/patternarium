<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Passwords;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Sets a new password for a person, e.g. when the managing person has forgotten theirs.
 * The app sends no mail, so this is the way back in (SPEC: Login und Personen).
 */
class ResetPassword extends Command
{
    protected $signature = 'user:reset-password {name : The name of the person}';

    protected $description = 'Set a new password for a person of the optional login';

    public function handle(): int
    {
        $person = User::query()->where('name', $this->argument('name'))->first();
        if ($person === null) {
            $this->error(__('people.reset.unknown', ['name' => $this->argument('name')]));

            return self::FAILURE;
        }

        $password = (string) $this->secret(__('people.reset.password'));
        $confirmation = (string) $this->secret(__('people.reset.confirm'));

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => Passwords::rules()],
            [],
            ['password' => __('people.fields.password')],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $person->forceFill(['password' => $password])->save();
        $this->info(__('people.reset.done', ['name' => $person->name]));

        return self::SUCCESS;
    }
}
