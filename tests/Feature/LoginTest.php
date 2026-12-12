<?php

use App\Livewire\People;
use App\Livewire\Settings;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\User;
use App\Support\CurrentUser;
use App\Support\Login;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

/*
 * Release 2, ticket 09: the optional login (SPEC: Login und Personen). Without it the
 * app behaves as before, as the default person.
 */

function enableLogin(string $name = 'Anni', string $password = 'geheim123'): User
{
    $manager = Login::manager();
    Login::enable($manager, $name, $password);

    return $manager->refresh();
}

function addPerson(string $name, string $password = 'passwort1'): User
{
    return User::factory()->create(['name' => $name, 'password' => $password]);
}

describe('without login', function () {
    it('is off on a fresh installation', function () {
        expect(Login::enabled())->toBeFalse();
    });

    it('runs as the default person, who is the managing person', function () {
        $default = CurrentUser::get();

        expect($default->email)->toBe(User::DEFAULT_EMAIL)
            ->and($default->is_manager)->toBeTrue()
            ->and(Login::manager()->is($default))->toBeTrue();
    });

    it('opens every page without signing in', function () {
        $this->get(route('library'))->assertOk();
        $this->get(route('settings'))->assertOk();
    });

    it('sends the sign-in page back to the library', function () {
        $this->get(route('login'))->assertRedirect(route('library'));
    });

    it('shows no person menu in the header', function () {
        $this->get(route('library'))->assertDontSee('data-person-menu', false);
    });
});

describe('switching the login on', function () {
    it('is offered under settings → people', function () {
        $this->get(route('settings'))->assertSee(route('settings.people'), false);

        $this->get(route('settings.people'))
            ->assertOk()
            ->assertSee(__('people.enable.title'));
    });

    it('gives the default person a name and password and signs them in', function () {
        Livewire::test(People::class)
            ->set('name', 'Anni')
            ->set('password', 'geheim123')
            ->set('password_confirmation', 'geheim123')
            ->call('enable')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings.people'));

        $manager = Login::manager();
        expect(Login::enabled())->toBeTrue()
            ->and($manager->name)->toBe('Anni')
            ->and($manager->is_manager)->toBeTrue()
            ->and(Hash::check('geheim123', $manager->password))->toBeTrue()
            ->and(Auth::id())->toBe($manager->id);
    });

    it('needs a name and a confirmed password of at least 8 characters', function () {
        Livewire::test(People::class)
            ->set('name', '')
            ->set('password', 'kurz')
            ->set('password_confirmation', 'kurz')
            ->call('enable')
            ->assertHasErrors(['name' => 'required', 'password' => 'min']);

        Livewire::test(People::class)
            ->set('name', 'Anni')
            ->set('password', 'geheim123')
            ->set('password_confirmation', 'anders123')
            ->call('enable')
            ->assertHasErrors(['password' => 'confirmed']);

        expect(Login::enabled())->toBeFalse();
    });

    it('stores the password only as a hash', function () {
        $manager = enableLogin(password: 'geheim123');

        expect($manager->getRawOriginal('password'))->not->toBe('geheim123');
    });

    it('lists the people once the login is on', function () {
        $manager = enableLogin();
        addPerson('Bea');

        $this->actingAs($manager)
            ->get(route('settings.people'))
            ->assertOk()
            ->assertSee('Anni')
            ->assertSee('Bea')
            ->assertSee(__('people.list.manager'))
            ->assertDontSee(__('people.enable.title'));
    });
});

describe('protection while the login is on', function () {
    beforeEach(fn () => enableLogin());

    it('sends guests from every page to the sign-in page', function (string $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    })->with(['library', 'settings', 'settings.people', 'inbox', 'hints', 'import', 'patterns.create']);

    it('protects pattern pages and files', function () {
        $pattern = Pattern::factory()->create();
        $file = PatternFile::factory()->for($pattern)->create();

        $this->get(route('patterns.show', $pattern))->assertRedirect(route('login'));
        $this->get(route('patterns.thumbnail', $pattern))->assertRedirect(route('login'));
        $this->get(route('pattern-files.download', $file))->assertRedirect(route('login'));
        $this->get(route('pattern-files.inline', $file))->assertRedirect(route('login'));
    });

    it('rejects Livewire actions of guests', function () {
        $this->withHeader('X-Livewire', '1')
            ->post(route('default-livewire.update'), [])
            ->assertStatus(419);
    });

    it('still serves the sign-in page, the Livewire script and the health check', function () {
        $this->get(route('login'))->assertOk();
        $this->get('/up')->assertOk();

        $script = collect(app('router')->getRoutes()->getRoutes())
            ->first(fn ($route) => str_ends_with($route->uri(), '/livewire.js'));
        $this->get('/'.$script->uri())->assertOk();
    });
});

describe('the sign-in page', function () {
    it('shows the people as tiles with name and initial', function () {
        enableLogin('Anni');
        addPerson('bea');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-person-tile', false)
            ->assertSee('Anni')
            ->assertSee('bea')
            ->assertSee('>B<', false)
            ->assertSee(__('auth.remember'));
    });

    it('preselects "stay signed in"', function () {
        enableLogin();

        $this->get(route('login'))->assertSee('name="remember" value="1" checked', false);
    });

    it('signs a person in with the right password and remembers them', function () {
        enableLogin();
        $bea = addPerson('Bea', 'passwort1');

        $response = $this->post(route('login.store'), ['user_id' => $bea->id, 'password' => 'passwort1', 'remember' => '1']);

        $response->assertRedirect(route('library'));
        $this->assertAuthenticatedAs($bea);
        $response->assertCookie(Auth::guard()->getRecallerName());
        expect(CurrentUser::get()->is($bea))->toBeTrue();
    });

    it('returns to the page that was asked for', function () {
        enableLogin();
        $bea = addPerson('Bea', 'passwort1');

        $this->get(route('inbox'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['user_id' => $bea->id, 'password' => 'passwort1'])
            ->assertRedirect(route('inbox'));
    });

    it('rejects a wrong password', function () {
        enableLogin();
        $bea = addPerson('Bea', 'passwort1');

        $this->from(route('login'))
            ->post(route('login.store'), ['user_id' => $bea->id, 'password' => 'falsch123'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['password' => __('auth.failed')]);

        $this->assertGuest();
    });

    it('blocks signing in for a while after 5 failed attempts', function () {
        enableLogin();
        $bea = addPerson('Bea', 'passwort1');

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['user_id' => $bea->id, 'password' => 'falsch123']);
        }

        $this->post(route('login.store'), ['user_id' => $bea->id, 'password' => 'passwort1'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();

        RateLimiter::clear('login|127.0.0.1');
    });

    it('starts a new session after signing in', function () {
        enableLogin();
        $bea = addPerson('Bea', 'passwort1');
        $this->startSession();
        $before = session()->getId();

        $this->post(route('login.store'), ['user_id' => $bea->id, 'password' => 'passwort1']);

        expect(session()->getId())->not->toBe($before);
    });

    it('sends signed-in people to the library', function () {
        $manager = enableLogin();

        $this->actingAs($manager)->get(route('login'))->assertRedirect(route('library'));
    });
});

describe('the person menu', function () {
    it('shows the initial and name of the signed-in person', function () {
        $manager = enableLogin('anni');

        $this->actingAs($manager)
            ->get(route('library'))
            ->assertSee('data-person-menu', false)
            ->assertSee('anni')
            ->assertSee(__('auth.menu.sign_out'))
            ->assertSee(__('auth.menu.switch'));
    });

    it('signs out and returns to the tiles', function () {
        $manager = enableLogin();

        $this->actingAs($manager)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    });
});

describe('the current person', function () {
    it('is the signed-in person, otherwise the managing person', function () {
        $manager = enableLogin();
        $bea = addPerson('Bea');

        expect(CurrentUser::get()->is($manager))->toBeTrue();

        $this->actingAs($bea);
        expect(CurrentUser::get()->is($bea))->toBeTrue();
    });
});

describe('people without e-mail', function () {
    it('creates people without an e-mail address', function () {
        $person = User::create(['name' => 'Carla', 'password' => 'passwort1']);

        expect($person->exists)->toBeTrue()
            ->and($person->email)->not->toBeEmpty();
    });
});

describe('resetting a forgotten password', function () {
    it('sets a new password from the command line', function () {
        $manager = enableLogin('Anni', 'geheim123');

        $this->artisan('user:reset-password', ['name' => 'Anni'])
            ->expectsQuestion(__('people.reset.password'), 'neuesPasswort')
            ->expectsQuestion(__('people.reset.confirm'), 'neuesPasswort')
            ->assertSuccessful();

        expect(Hash::check('neuesPasswort', $manager->refresh()->password))->toBeTrue();
    });

    it('rejects an unknown name', function () {
        $this->artisan('user:reset-password', ['name' => 'Niemand'])->assertFailed();
    });

    it('rejects a short or mismatching password', function () {
        $manager = enableLogin('Anni', 'geheim123');

        $this->artisan('user:reset-password', ['name' => 'Anni'])
            ->expectsQuestion(__('people.reset.password'), 'kurz')
            ->expectsQuestion(__('people.reset.confirm'), 'kurz')
            ->assertFailed();

        $this->artisan('user:reset-password', ['name' => 'Anni'])
            ->expectsQuestion(__('people.reset.password'), 'neuesPasswort')
            ->expectsQuestion(__('people.reset.confirm'), 'anderesPasswort')
            ->assertFailed();

        expect(Hash::check('geheim123', $manager->refresh()->password))->toBeTrue();
    });
});

it('keeps the settings page working with the login on', function () {
    $manager = enableLogin();
    $this->actingAs($manager);

    Livewire::test(Settings::class)->assertOk();
});
