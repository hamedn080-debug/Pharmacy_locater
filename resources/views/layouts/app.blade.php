{{-- Dark layout: the patient's pages and the sign-in pages.
     $heading shows a centred title with a back arrow; $bare hides the header and the bar at the bottom. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => $title])
    @yield('head')
</head>
<body class="night {{ $page }}">
    @include('partials.icons')
    @if (! isset($bare))
        <header class="top">
            @if (isset($heading))
                <a class="round back" href="/" aria-label="{{ __('ui.back') }}"><svg class="i"><use href="#i-back"/></svg></a>
                <h1 id="heading">{{ $heading }}</h1>
            @else
                <button type="button" class="round" id="open-menu" aria-label="{{ __('ui.menu') }}"><svg class="i"><use href="#i-menu"/></svg></button>
                <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="40" height="40">{{ __('ui.app') }}</a>
            @endif
            <a class="round bell" href="/account#notifications" aria-label="{{ __('ui.my_notifications') }}"><svg class="i"><use href="#i-bell"/></svg><span class="count" data-unread hidden></span></a>
        </header>
        <dialog id="menu" aria-label="{{ __('ui.menu') }}">
            <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="44" height="44">{{ __('ui.app') }}</a>
            <a href="/"><svg class="i"><use href="#i-home"/></svg>{{ __('ui.home') }}</a>
            @if (auth()->check())
                @if (auth()->user()->hasPermission('pharmacies.review'))
                    <a href="/admin"><svg class="i"><use href="#i-chart"/></svg>{{ __('ui.admin_title') }}</a>
                @endif
                @if (auth()->user()->hasPermission('pharmacy.manage'))
                    <a href="/owner"><svg class="i"><use href="#i-store"/></svg>{{ __('ui.owner') }}</a>
                @endif
                <a href="/account"><svg class="i"><use href="#i-user"/></svg>{{ __('ui.account') }}</a>
                <form method="post" action="/logout">
                    @csrf
                    <button><svg class="i"><use href="#i-logout"/></svg>{{ __('ui.logout') }}</button>
                </form>
            @else
                <a href="/login"><svg class="i"><use href="#i-user"/></svg>{{ __('ui.login') }}</a>
                <a href="/register"><svg class="i"><use href="#i-plus"/></svg>{{ __('ui.register') }}</a>
            @endif
        </dialog>
    @endif
    <main>@yield('content')</main>
    @if (! isset($bare))
        <nav class="dock" aria-label="{{ __('ui.menu') }}">
            <a href="/"><svg class="i"><use href="#i-home"/></svg>{{ __('ui.home') }}</a>
            <a href="/#map"><svg class="i"><use href="#i-map"/></svg>{{ __('ui.map') }}</a>
            <a class="dock-main" href="/#search" aria-label="{{ __('ui.search') }}"><svg class="i"><use href="#i-plus"/></svg></a>
            <a href="/account#reservations"><svg class="i"><use href="#i-bag"/></svg>{{ __('ui.my_reservations') }}</a>
            <a href="/account#notifications"><svg class="i"><use href="#i-user"/></svg>{{ __('ui.account') }}</a>
        </nav>
    @endif
    @include('partials.foot')
    @yield('scripts')
</body>
</html>
