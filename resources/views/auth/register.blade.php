@extends('layouts.app', ['title' => __('ui.register'), 'page' => 'page-auth', 'bare' => true])
@section('content')
    <form method="post" action="/register" class="auth">
        @csrf
        <a class="logo" href="/" aria-label="{{ __('ui.app') }}"><img src="/img/logo.svg" alt="" width="112" height="112"></a>
        <h1>{{ __('ui.register') }} / <a href="/login">{{ __('ui.sign_in') }}</a></h1>
        @if ($errors->any())
            <ul class="form-error" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <div class="choice" role="radiogroup" aria-label="{{ __('ui.account_type') }}">
            <label><input type="radio" name="account" value="customer" @checked(old('account', 'customer') === 'customer')><span>{{ __('ui.type_customer') }}</span></label>
            <label><input type="radio" name="account" value="pharmacy_owner" @checked(old('account') === 'pharmacy_owner')><span>{{ __('ui.type_owner') }}</span></label>
        </div>
        <p class="hint">{{ __('ui.owner_note') }}</p>
        <label>{{ __('ui.name') }}<input name="name" value="{{ old('name') }}" required maxlength="150" autocomplete="name"></label>
        <label>{{ __('ui.phone') }}<input type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="0912345678"></label>
        <label>{{ __('ui.city') }}
            <select name="city_id" required>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(old('city_id') == $city->id)>{{ $city->name_ar }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com"></label>
        <label>{{ __('ui.password') }}<input type="password" name="password" required minlength="8" autocomplete="new-password"><small>{{ __('ui.password_hint') }}</small></label>
        <label>{{ __('ui.password_again') }}<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        <button class="primary wide">{{ __('ui.create_account') }}</button>
        <p class="or"><span>{{ __('ui.or') }}</span></p>
        <p class="auth-foot">{{ __('ui.have_account') }}<a href="/login">{{ __('ui.sign_in') }}</a></p>
    </form>
@endsection
