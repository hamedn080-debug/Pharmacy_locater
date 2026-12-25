{{-- Light layout with the purple menu on the left: the pharmacy and the administration.
     On a phone the menu slides in from the button in the header. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => $title])
    @yield('head')
</head>
<body class="day">
    @include('partials.icons')
    <aside class="side" id="side">
        <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="34" height="34">{{ __('ui.app') }}</a>
        <nav id="tabs">
            @foreach ($tabs as $tab => $icon)
                <button type="button" data-tab="{{ $tab }}"><svg class="i"><use href="#i-{{ $icon }}"/></svg>{{ __('ui.tab_'.$tab) }}</button>
            @endforeach
        </nav>
        <nav>
            <a href="/account#notifications"><svg class="i"><use href="#i-bell"/></svg>{{ __('ui.my_notifications') }}<span class="count" data-unread hidden></span></a>
            <a href="/"><svg class="i"><use href="#i-search"/></svg>{{ __('ui.patient_site') }}<svg class="i more"><use href="#i-back"/></svg></a>
            <form method="post" action="/logout">
                @csrf
                <button><svg class="i"><use href="#i-logout"/></svg>{{ __('ui.logout') }}</button>
            </form>
        </nav>
        <div class="who">
            <span class="avatar"><svg class="i"><use href="#i-user"/></svg></span>
            <span>{{ auth()->user()->name }}<small>{{ auth()->user()->role->label_ar }}</small></span>
        </div>
    </aside>
    <div class="stage">
        <header class="stage-top">
            <span class="avatar"><svg class="i"><use href="#i-user"/></svg></span>
            <button type="button" class="round" id="open-side" aria-label="{{ __('ui.menu') }}"><svg class="i"><use href="#i-menu"/></svg></button>
        </header>
        <main>
            <div class="title-row"><h1 id="heading">{{ $title }}</h1><div id="picker"></div></div>
            <div id="banner"></div>
            <div id="panel"></div>
        </main>
    </div>
    @include('partials.foot')
    @yield('scripts')
</body>
</html>
