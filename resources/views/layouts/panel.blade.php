{{-- Light layout with a dark side menu: the pharmacy and the administration.
     On a phone the same menu becomes a bar at the bottom. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => $title])
    @yield('head')
</head>
<body class="day">
    @include('partials.icons')
    <aside class="side">
        <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="38" height="38">{{ __('ui.app') }}</a>
        <nav id="tabs">
            @foreach ($tabs as $tab => $icon)
                <button type="button" data-tab="{{ $tab }}"><svg class="i"><use href="#i-{{ $icon }}"/></svg><span>{{ __('ui.tab_'.$tab) }}</span></button>
            @endforeach
        </nav>
        <div class="who">
            <svg class="i"><use href="#i-user"/></svg>
            <span>{{ auth()->user()->name }}<small>{{ auth()->user()->role->label_ar }}</small></span>
        </div>
    </aside>
    <div class="stage">
        <header class="stage-top">
            <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="34" height="34"></a>
            <h1>{{ $title }}</h1>
            <div id="picker"></div>
            <a class="round" href="/" aria-label="{{ __('ui.search') }}"><svg class="i"><use href="#i-search"/></svg></a>
            <a class="round" href="/account#notifications" aria-label="{{ __('ui.my_notifications') }}"><svg class="i"><use href="#i-bell"/></svg><span class="count" data-unread hidden></span></a>
            <form method="post" action="/logout">
                @csrf
                <button class="round" aria-label="{{ __('ui.logout') }}"><svg class="i"><use href="#i-logout"/></svg></button>
            </form>
        </header>
        <main>
            <div id="banner"></div>
            <div id="panel"></div>
        </main>
    </div>
    @include('partials.foot')
    @yield('scripts')
</body>
</html>
