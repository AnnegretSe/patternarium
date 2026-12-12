<?php

use App\Enums\PatternStatus;
use App\Livewire\People\ManagePeople;
use App\Livewire\People\OwnAccount;
use App\Models\Comment;
use App\Models\Pattern;
use App\Models\User;
use App\Support\Login;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

/*
 * Release 2, ticket 10: the managing person adds, renames and removes people, resets
 * their passwords and hands over the role; everyone changes their own name and password
 * (SPEC: Login und Personen).
 */

function managerSignedIn(string $name = 'Anni', string $password = 'geheim123'): User
{
    $manager = Login::manager();
    Login::enable($manager, $name, $password);
    $manager->refresh();
    test()->actingAs($manager);

    return $manager;
}

function person(string $name, string $password = 'passwort1'): User
{
    return User::factory()->create(['name' => $name, 'password' => $password]);
}

describe('the managing person', function () {
    it('adds a person who then appears on the sign-in page', function () {
        managerSignedIn();

        Livewire::test(ManagePeople::class)
            ->set('newName', 'Bea')
            ->set('newPassword', 'startpasswort')
            ->set('newPassword_confirmation', 'startpasswort')
            ->call('add')
            ->assertHasNoErrors();

        $bea = User::query()->where('name', 'Bea')->sole();
        expect($bea->is_manager)->toBeFalse()
            ->and(Hash::check('startpasswort', $bea->password))->toBeTrue();

        auth()->logout();
        $this->get(route('login'))->assertSee('Bea');
    });

    it('requires a unique name and a valid start password', function () {
        managerSignedIn();
        person('Bea');

        Livewire::test(ManagePeople::class)
            ->set('newName', 'Bea')
            ->set('newPassword', 'kurz')
            ->set('newPassword_confirmation', 'kurz')
            ->call('add')
            ->assertHasErrors(['newName' => 'unique', 'newPassword' => 'min']);

        expect(User::query()->where('name', 'Bea')->count())->toBe(1);
    });

    it('renames a person', function () {
        managerSignedIn();
        $bea = person('Bea');

        Livewire::test(ManagePeople::class)
            ->call('startRename', $bea->id)
            ->set('renameName', 'Beate')
            ->call('rename')
            ->assertHasNoErrors();

        expect($bea->refresh()->name)->toBe('Beate');
    });

    it('resets the password of a person', function () {
        managerSignedIn();
        $bea = person('Bea', 'altesPasswort');

        Livewire::test(ManagePeople::class)
            ->call('startReset', $bea->id)
            ->set('resetPassword', 'neuesPasswort')
            ->set('resetPassword_confirmation', 'neuesPasswort')
            ->call('saveReset')
            ->assertHasNoErrors();

        expect(Hash::check('neuesPasswort', $bea->refresh()->password))->toBeTrue();
    });

    it('removes a person with their statuses but keeps their comments', function () {
        $manager = managerSignedIn();
        $bea = person('Bea');
        $pattern = Pattern::factory()->create();
        $pattern->setStatus(PatternStatus::Done, $bea);
        $pattern->setStatus(PatternStatus::WantToMake, $manager);
        $comment = $pattern->comments()->create(['body' => 'Ärmel 2 cm länger']);

        Livewire::test(ManagePeople::class)
            ->call('remove', $bea->id)
            ->assertHasNoErrors();

        expect(User::find($bea->id))->toBeNull()
            ->and($pattern->statusFor($manager))->toBe(PatternStatus::WantToMake)
            ->and($pattern->statuses()->count())->toBe(1)
            ->and(Comment::find($comment->id))->not->toBeNull();
    });

    it('cannot remove the managing person', function () {
        $manager = managerSignedIn();

        Livewire::test(ManagePeople::class)
            ->call('remove', $manager->id)
            ->assertForbidden();

        expect(User::find($manager->id))->not->toBeNull();
    });

    it('hands over the managing role, then is a normal person', function () {
        $manager = managerSignedIn();
        $bea = person('Bea');

        Livewire::test(ManagePeople::class)
            ->call('handOver', $bea->id)
            ->assertHasNoErrors();

        expect($bea->refresh()->is_manager)->toBeTrue()
            ->and($manager->refresh()->is_manager)->toBeFalse()
            ->and(Login::manager()->is($bea))->toBeTrue();

        // The former managing person can now be removed by the new one.
        $this->actingAs($bea);
        Livewire::test(ManagePeople::class)->call('remove', $manager->id)->assertHasNoErrors();
        expect(User::find($manager->id))->toBeNull();
    });

    it('shows the people with the managing actions on the people page', function () {
        managerSignedIn();
        person('Bea');

        $this->get(route('settings.people'))
            ->assertOk()
            ->assertSee('data-manage-people', false)
            ->assertSee('Bea')
            ->assertSee(__('people.manage.remove'));
    });

    it('asks before removing a person or handing over the role', function () {
        managerSignedIn();
        person('Bea');

        $this->get(route('settings.people'))
            ->assertSee('role="alertdialog"', false)
            ->assertSee(__('people.manage.remove_confirm', ['name' => 'Bea']))
            ->assertSee(__('people.manage.hand_over_confirm', ['name' => 'Bea']));
    });
});

describe('other people', function () {
    it('do not see the managing actions', function () {
        managerSignedIn();
        $bea = person('Bea');
        $this->actingAs($bea);

        $this->get(route('settings.people'))
            ->assertOk()
            ->assertDontSee('data-manage-people', false)
            ->assertSee('data-own-account', false);
    });

    it('cannot run them directly either', function () {
        $manager = managerSignedIn();
        $bea = person('Bea');
        $carl = person('Carl');
        $this->actingAs($bea);

        Livewire::test(ManagePeople::class)->call('remove', $carl->id)->assertForbidden();
        Livewire::test(ManagePeople::class)->call('handOver', $bea->id)->assertForbidden();
        Livewire::test(ManagePeople::class)
            ->set('newName', 'Dora')
            ->set('newPassword', 'passwort1')
            ->set('newPassword_confirmation', 'passwort1')
            ->call('add')
            ->assertForbidden();

        expect(User::find($carl->id))->not->toBeNull()
            ->and(User::query()->where('name', 'Dora')->exists())->toBeFalse()
            ->and($manager->refresh()->is_manager)->toBeTrue();
    });
});

describe('own account', function () {
    it('changes the own name', function () {
        managerSignedIn();
        $bea = person('Bea');
        $this->actingAs($bea);

        Livewire::test(OwnAccount::class)
            ->set('name', 'Beate')
            ->call('saveName')
            ->assertHasNoErrors();

        expect($bea->refresh()->name)->toBe('Beate');
    });

    it('keeps names unique', function () {
        managerSignedIn('Anni');
        $bea = person('Bea');
        $this->actingAs($bea);

        Livewire::test(OwnAccount::class)
            ->set('name', 'Anni')
            ->call('saveName')
            ->assertHasErrors(['name' => 'unique']);
    });

    it('changes the own password after confirming the current one', function () {
        managerSignedIn();
        $bea = person('Bea', 'altesPasswort');
        $this->actingAs($bea);

        Livewire::test(OwnAccount::class)
            ->set('currentPassword', 'falsch')
            ->set('password', 'neuesPasswort')
            ->set('password_confirmation', 'neuesPasswort')
            ->call('savePassword')
            ->assertHasErrors(['currentPassword']);
        expect(Hash::check('altesPasswort', $bea->refresh()->password))->toBeTrue();

        Livewire::test(OwnAccount::class)
            ->set('currentPassword', 'altesPasswort')
            ->set('password', 'neuesPasswort')
            ->set('password_confirmation', 'neuesPasswort')
            ->call('savePassword')
            ->assertHasNoErrors();
        expect(Hash::check('neuesPasswort', $bea->refresh()->password))->toBeTrue();
    });
});

describe('without login', function () {
    it('offers no managing', function () {
        $default = Login::manager();
        person('Bea');

        Livewire::test(ManagePeople::class)->call('remove', User::query()->where('name', 'Bea')->value('id'))->assertForbidden();
        Livewire::test(OwnAccount::class)->set('name', 'X')->call('saveName')->assertForbidden();

        $this->get(route('settings.people'))->assertDontSee('data-manage-people', false);
        expect($default->refresh()->name)->toBe(User::DEFAULT_NAME);
    });
});
