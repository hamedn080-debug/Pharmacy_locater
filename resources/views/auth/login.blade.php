@extends('layouts.app')
@section('title', __('ui.login'))
@section('content')
    <form method="post" action="/login" class="card narrow">
        @csrf
        <h1>{{ __('ui.login') }}</h1>
        @if ($errors->any())
            <p class="form-error" role="alert">{{ $errors->first() }}</p>
        @endif
        <label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr"></label>
        <label>{{ __('ui.password') }}<input type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
        <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('ui.remember') }}</label>
        <button class="primary wide">{{ __('ui.login') }}</button>
        <p>{{ __('ui.no_account') }} <a href="/register">{{ __('ui.register') }}</a></p>
    </form>
@endsection
