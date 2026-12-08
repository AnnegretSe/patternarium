{{-- Magnifier in the header (SPEC: Oberfläche). In the library a click opens or closes the
     search bar in place; elsewhere it goes to the library with the search open. "/" only
     opens (or jumps into) the search. --}}
<a
    href="{{ route('library', ['search' => 1]) }}"
    data-search-button
    class="rounded-full p-2 hover:bg-bg"
    title="{{ __('layout.search.hint') }}"
    x-data="searchButton"
    x-bind:aria-expanded="expanded.toString()"
    x-on:search-state.window="expanded = $event.detail.open"
    x-on:click.prevent="go('toggle-search')"
    x-on:keydown.slash.window="onSlash($event)"
>
    <x-icons.magnifier class="size-6" />
    <span class="sr-only">{{ __('layout.search.open') }}</span>
</a>
