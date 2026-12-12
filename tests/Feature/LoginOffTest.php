<?php

use App\Enums\PatternStatus;
use App\Livewire\People;
use App\Models\Pattern;
use App\Models\User;
use App\Support\CurrentUser;
use App\Support\Login;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

/*
 * Release 2, ticket 13: the managing person switches the login off again (SPEC: Login
 * und Personen). The other people stay and are back once the login is on again.
 */

/** @return array{User, User} the managing person and one other person */
function loginOffSetup(): array
{
    $manager = Login::manager();
    Login::enable($manager, 'Anni', 'geheim123');
    $other = User::factory()->create(['name' => 'Kim', 'password' => 'passwort1']);

    return [$manager->refresh(), $other];
}

describe('switching the login off', function () {
    it('is offered to the managing person with a warning', function () {
        [$manager] = loginOffSetup();

        $this->actingAs($manager)->get(route('settings.people'))
            ->assertSee('data-disable-login', false)
            ->assertSee(__('login_switch.disable.warning'))
            ->assertSee('role="alertdialog"', false);
    });

    it('is not offered to other people', function () {
        [, $other] = loginOffSetup();

        $this->actingAs($other)->get(route('settings.people'))
            ->assertDontSee('data-disable-login', false);
    });

    it('cannot be triggered by other people', function () {
        [, $other] = loginOffSetup();
        $this->actingAs($other);

        Livewire::test(People::class)->call('disable')->assertForbidden();

        expect(Login::enabled())->toBeTrue();
    });

    it('opens the app without signing in afterwards', function () {
        [$manager] = loginOffSetup();
        $this->actingAs($manager);

        Livewire::test(People::class)
            ->call('disable')
            ->assertRedirect(route('settings.people'));

        expect(Login::enabled())->toBeFalse()
            ->and(Auth::check())->toBeFalse();

        $this->get(route('library'))->assertOk();
        $this->get(route('login'))->assertRedirect(route('library'));
    });

    it('then runs as the managing person', function () {
        [$manager] = loginOffSetup();
        Login::disable();

        expect(CurrentUser::get()->is($manager))->toBeTrue();
    });

    it('signs everyone out on every device', function () {
        [$manager, $other] = loginOffSetup();
        $other->forceFill(['remember_token' => 'kim-token'])->save();
        DB::table('sessions')->insert([
            ['id' => 'kim-session', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'guest-session', 'user_id' => null, 'payload' => '', 'last_activity' => time()],
        ]);

        Login::disable();

        expect($other->fresh()->remember_token)->not->toBe('kim-token')
            ->and(DB::table('sessions')->pluck('id')->all())->toBe(['guest-session']);
    });

    it('keeps the other people with their password and status', function () {
        [$manager, $other] = loginOffSetup();
        $pattern = Pattern::factory()->create();
        $pattern->setStatus(PatternStatus::Done, $other);

        Login::disable();

        $other->refresh();
        expect(User::count())->toBe(2)
            ->and(Hash::check('passwort1', $other->password))->toBeTrue()
            ->and($pattern->statusFor($other))->toBe(PatternStatus::Done)
            ->and($pattern->statusFor($manager))->toBeNull();
    });

    it('shows the managing person’s status afterwards', function () {
        [$manager, $other] = loginOffSetup();
        $pattern = Pattern::factory()->create();
        $pattern->setStatus(PatternStatus::InProgress, $manager);
        $pattern->setStatus(PatternStatus::Done, $other);
        Login::disable();

        expect($pattern->fresh()->status)->toBe(PatternStatus::InProgress);
    });
});

describe('switching the login on again', function () {
    it('asks only for the managing person’s password', function () {
        loginOffSetup();
        Login::disable();

        $this->get(route('settings.people'))
            ->assertSee('data-reenable-login', false)
            ->assertDontSee('data-enable-login', false);
    });

    it('rejects a wrong password', function () {
        loginOffSetup();
        Login::disable();

        Livewire::test(People::class)
            ->set('reenablePassword', 'falsch123')
            ->call('reenable')
            ->assertHasErrors('reenablePassword');

        expect(Login::enabled())->toBeFalse();
    });

    it('switches the login on again and keeps every password', function () {
        [$manager, $other] = loginOffSetup();
        Login::disable();

        Livewire::test(People::class)
            ->set('reenablePassword', 'geheim123')
            ->call('reenable')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings.people'));

        expect(Login::enabled())->toBeTrue()
            ->and(Auth::user()?->is($manager))->toBeTrue()
            ->and(Hash::check('passwort1', $other->fresh()->password))->toBeTrue()
            ->and($manager->fresh()->name)->toBe('Anni');
    });

    it('still offers the first switch-on with name and password on a fresh installation', function () {
        $this->get(route('settings.people'))
            ->assertSee('data-enable-login', false)
            ->assertDontSee('data-reenable-login', false);
    });
});
