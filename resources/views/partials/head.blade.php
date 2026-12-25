<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#2c0b40">
<title>{{ $title }} | {{ __('ui.app') }}</title>
<link rel="icon" href="/img/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="/css/app.css">
{{-- The Cairo font arrives after the page is shown. On a weak connection the text appears in the phone's own font. --}}
<link rel="stylesheet" media="print" onload="this.media='all'" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap">
