@extends('layouts.app', ['title' => __('ui.login'), 'page' => 'page-auth'])
@section('content')
    <form method="post" action="/login" class="card narrow">
        @csrf
        <img class="logo" src="/img/logo.svg" alt="" width="84" height="84">
        <h1>{{ __('ui.app') }}</h1>
        <div class="two">
            <a href="/login" aria-current="page">{{ __('ui.login') }}</a>
            <a href="/register">{{ __('ui.register') }}</a>
        </div>
        @if ($errors->any())
            <p class="form-error" role="alert">{{ $errors->first() }}</p>
        @endif
        <label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr"></label>
        <label>{{ __('ui.password') }}<input type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
        <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('ui.remember') }}</label>
        <button class="primary wide">{{ __('ui.login') }}</button>
    </form>
@endsection
