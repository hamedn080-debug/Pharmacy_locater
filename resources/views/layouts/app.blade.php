<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14315c">
    <title>@yield('title') | {{ __('ui.app') }}</title>
    <link rel="stylesheet" href="/css/app.css">
    @yield('head')
</head>
<body class="@yield('body_class')">
    <header class="top">
        <a class="brand" href="/">{{ __('ui.app') }}</a>
        <nav>
            @if (auth()->check())
                @if (auth()->user()->hasPermission('pharmacies.review'))
                    <a href="/admin">{{ __('ui.admin') }}</a>
                @endif
                @if (auth()->user()->hasPermission('pharmacy.manage'))
                    <a href="/owner">{{ __('ui.owner') }}</a>
                @endif
                <a href="/account">{{ __('ui.account') }}<span id="unread" class="count" hidden></span></a>
                <form method="post" action="/logout">
                    @csrf
                    <button class="link">{{ __('ui.logout') }}</button>
                </form>
            @else
                <a href="/login">{{ __('ui.login') }}</a>
                <a href="/register">{{ __('ui.register') }}</a>
            @endif
        </nav>
    </header>
    <main>@yield('content')</main>
    <noscript><p class="notice">{{ __('ui.needs_js') }}</p></noscript>
    <div id="toasts" role="status" aria-live="polite"></div>
    <script>
        window.PC = {
            t: {{ Illuminate\Support\Js::from(__('js')) }},
            role: {{ Illuminate\Support\Js::from(auth()->user()?->role->name) }},
            rules: {{ Illuminate\Support\Js::from(['max_units' => config('pharmaconnect.max_units_per_hold'), 'hold_minutes' => config('pharmaconnect.hold_minutes')]) }},
        };
    </script>
    <script src="/js/app.js"></script>
    @yield('scripts')
</body>
</html>
