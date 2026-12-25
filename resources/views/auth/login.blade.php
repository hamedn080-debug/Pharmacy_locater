@extends('layouts.app', ['title' => __('ui.login'), 'page' => 'page-auth', 'bare' => true])
@section('content')
    <form method="post" action="/login" class="auth">
        @csrf
        <a class="logo" href="/" aria-label="{{ __('ui.app') }}"><img src="/img/logo.svg" alt="" width="112" height="112"></a>
        <h1><a href="/register">{{ __('ui.register') }}</a> / {{ __('ui.sign_in') }}</h1>
        @if ($errors->any())
            <p class="form-error" role="alert">{{ $errors->first() }}</p>
        @endif
        <label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com"></label>
        <label>{{ __('ui.password') }}<input type="password" name="password" required autocomplete="current-password" placeholder="••••••••"></label>
        <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('ui.remember') }}</label>
        <button class="primary wide">{{ __('ui.enter') }}</button>
        <p class="or"><span>{{ __('ui.or') }}</span></p>
        <p class="auth-foot">{{ __('ui.no_account') }}<a href="/register">{{ __('ui.create_account') }}</a></p>
    </form>
@endsection
