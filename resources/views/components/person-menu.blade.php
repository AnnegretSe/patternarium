{{-- Person menu in the header (release 2, SPEC: Login und Personen); only while the login is on. --}}
@if (\App\Support\Login::enabled() && auth()->check())
    @php($person = auth()->user())
    <div
        class="relative"
        data-person-menu
        x-data="{ open: false }"
        x-on:keydown.escape.window="open = false"
        x-on:click.outside="open = false"
    >
        <button
            type="button"
            class="flex size-10 items-center justify-center rounded-full border-2 border-patina font-serif text-lg font-bold text-patina hover:bg-bg"
            aria-haspopup="menu"
            x-bind:aria-expanded="open.toString()"
            aria-expanded="false"
            x-on:click="open = !open"
            title="{{ __('auth.menu.open', ['name' => $person->name]) }}"
        >
            <span aria-hidden="true">{{ $person->initial() }}</span>
            <span class="sr-only">{{ __('auth.menu.open', ['name' => $person->name]) }}</span>
        </button>

        <div
            x-cloak
            x-show="open"
            x-transition.origin.top.right
            role="menu"
            class="seam absolute right-0 z-20 mt-2 w-56 rounded-md border bg-surface py-1 shadow-lg"
        >
            <p class="px-4 py-2 text-sm text-ink/75">
                {{ __('auth.menu.signed_in_as') }}
                <span class="block font-semibold text-ink">{{ $person->name }}</span>
            </p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" role="menuitem" class="block w-full px-4 py-2 text-start hover:bg-bg">
                    {{ __('auth.menu.switch') }}
                </button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" role="menuitem" class="block w-full px-4 py-2 text-start hover:bg-bg">
                    {{ __('auth.menu.sign_out') }}
                </button>
            </form>
        </div>
    </div>
@endif
