<div class="mx-auto max-w-3xl">
    {{-- The guide is our own Markdown from docs/ (raw HTML in it is escaped by App\Help\UserGuide). --}}
    <article class="user-guide" lang="{{ $language }}">
        {!! $html !!}
    </article>
</div>
