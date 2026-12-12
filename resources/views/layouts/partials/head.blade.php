{{-- Shared <head> of the app layout and the sign-in page; theme and language come from this browser. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ? $title.' · ' : '' }}{{ __('layout.app_name') }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
