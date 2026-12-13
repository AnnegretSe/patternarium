<?php

namespace App\Providers;

use App\Files\FilePropertySuggester;
use App\Files\LanguageSuggester;
use App\Files\PatternImageStore;
use App\Files\PdfInspector;
use App\Files\TitleSuggester;
use App\Hints\HintChecker;
use App\Hints\Rules;
use App\Import\ImportTitle;
use App\Support\SearchText;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Rules of "Nacharbeiten"; a new rule only needs to be added here (and its texts).
        $this->app->singleton(HintChecker::class, fn () => new HintChecker([
            new Rules\CrypticTitle,
            new Rules\MissingManufacturer,
            new Rules\MissingCover,
            new Rules\GuessedFileProperties,
            new Rules\NoCategory,
            new Rules\NoFiles,
            new Rules\PossibleDuplicate,
        ]));

        $this->app->singleton(LanguageSuggester::class, fn () => new LanguageSuggester(config('import.languages', [])));
        $this->app->singleton(
            FilePropertySuggester::class,
            fn ($app) => new FilePropertySuggester(
                config('import.keywords'),
                config('import.title_stopwords'),
                config('import.motif_extensions'),
                $app->make(LanguageSuggester::class),
            ),
        );
        $this->app->singleton(
            ImportTitle::class,
            fn () => new ImportTitle(config('import.keywords'), config('import.title_stopwords'), config('import.languages', [])),
        );
        $this->app->singleton(
            TitleSuggester::class,
            fn ($app) => new TitleSuggester(
                $app->make(FilePropertySuggester::class),
                // The filename keywords (A0, Beamer, Anleitung …) are no names either.
                [...config('import.title_filler_words'), ...Arr::flatten(config('import.keywords'))],
                config('import.title_metadata_rejects'),
                config('import.pdf.max_mb'),
            ),
        );
        $this->app->singleton(
            PdfInspector::class,
            fn () => new PdfInspector(config('import.pdf')),
        );
        $this->app->singleton(
            PatternImageStore::class,
            fn () => new PatternImageStore(
                config('import.keywords.cover'),
                config('import.image_extensions'),
                config('import.keywords.image'),
                config('import.motif_extensions'),
            ),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // File sizes and numbers in the default language; SetLanguage switches per request.
        Number::useLocale(app()->getLocale());

        // fold() for umlaut-aware search (App\Support\SearchText).
        Event::listen(ConnectionEstablished::class, fn (ConnectionEstablished $event) => SearchText::register($event->connection));
    }
}
