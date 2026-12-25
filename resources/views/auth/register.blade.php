@extends('layouts.app')
@section('title', __('ui.register'))
@section('content')
    <form method="post" action="/register" class="card narrow">
        @csrf
        <h1>{{ __('ui.register') }}</h1>
        @if ($errors->any())
            <ul class="form-error" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <fieldset class="choice">
            <legend>{{ __('ui.account_type') }}</legend>
            <label><input type="radio" name="account" value="customer" @checked(old('account', 'customer') === 'customer')> {{ __('ui.type_customer') }}</label>
            <label><input type="radio" name="account" value="pharmacy_owner" @checked(old('account') === 'pharmacy_owner')> {{ __('ui.type_owner') }}</label>
        </fieldset>
        <p class="hint">{{ __('ui.owner_note') }}</p>
        <label>{{ __('ui.name') }}<input name="name" value="{{ old('name') }}" required maxlength="150" autocomplete="name"></label>
        <label>{{ __('ui.phone') }}<input type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" dir="ltr" placeholder="0912345678"></label>
        <label>{{ __('ui.city') }}
            <select name="city_id" required>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id') == $city->id)>{{ $city->name_ar }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr"></label>
        <label>{{ __('ui.password') }}<input type="password" name="password" required minlength="8" autocomplete="new-password" dir="ltr"><small>{{ __('ui.password_hint') }}</small></label>
        <label>{{ __('ui.password_again') }}<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" dir="ltr"></label>
        <button class="primary wide">{{ __('ui.register') }}</button>
        <p>{{ __('ui.have_account') }} <a href="/login">{{ __('ui.login') }}</a></p>
    </form>
@endsection
