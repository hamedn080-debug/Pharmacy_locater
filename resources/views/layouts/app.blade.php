{{-- Dark layout: the patient's pages and the sign-in pages. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => $title])
    @yield('head')
</head>
<body class="night {{ $page ?? '' }}">
    @include('partials.icons')
    <header class="top">
        <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="36" height="36">{{ __('ui.app') }}</a>
        <nav>
            @if (auth()->check())
                @if (auth()->user()->hasPermission('pharmacies.review'))
                    <a href="/admin">{{ __('ui.admin') }}</a>
                @endif
                @if (auth()->user()->hasPermission('pharmacy.manage'))
                    <a href="/owner">{{ __('ui.owner') }}</a>
                @endif
                <a class="wide-only" href="/account">{{ __('ui.account') }}</a>
                <a class="round" href="/account#notifications" aria-label="{{ __('ui.my_notifications') }}"><svg class="i"><use href="#i-bell"/></svg><span class="count" data-unread hidden></span></a>
                <form method="post" action="/logout">
                    @csrf
                    <button class="round" aria-label="{{ __('ui.logout') }}"><svg class="i"><use href="#i-logout"/></svg></button>
                </form>
            @else
                <a href="/login">{{ __('ui.login') }}</a>
                <a class="wide-only" href="/register">{{ __('ui.register') }}</a>
            @endif
        </nav>
    </header>
    <main>@yield('content')</main>
    <nav class="dock" aria-label="{{ __('ui.app') }}">
        <a href="/"><svg class="i"><use href="#i-home"/></svg>{{ __('ui.home') }}</a>
        <a href="/#map"><svg class="i"><use href="#i-map"/></svg>{{ __('ui.map') }}</a>
        <a class="dock-main" href="/#search" aria-label="{{ __('ui.search') }}"><svg class="i"><use href="#i-search"/></svg></a>
        <a href="/account#reservations"><svg class="i"><use href="#i-ticket"/></svg>{{ __('ui.my_reservations') }}</a>
        <a href="/account#notifications"><svg class="i"><use href="#i-bell"/></svg>{{ __('ui.my_notifications') }}</a>
    </nav>
    @include('partials.foot')
    @yield('scripts')
</body>
</html>
