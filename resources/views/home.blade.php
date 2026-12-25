@extends('layouts.app')
@section('title', __('ui.tagline'))
@section('body_class', 'page-home')
@section('head')
    @include('partials.map-css')
@endsection
@section('content')
    <form id="search" class="search" role="search">
        <h1>{{ __('ui.tagline') }}</h1>
        <div class="search-row">
            <label class="sr" for="q">{{ __('ui.search_label') }}</label>
            <input id="q" name="q" type="search" minlength="2" maxlength="100" autocomplete="off" enterkeyhint="search"
                   placeholder="{{ __('ui.search_hint') }}">
            <button class="primary">{{ __('ui.search') }}</button>
        </div>
        <div class="filters">
            <label class="sr" for="city">{{ __('ui.city') }}</label>
            <select id="city" name="city_id">
                <option value="">{{ __('ui.all_cities') }}</option>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}">{{ $city->name_ar }}</option>
                @endforeach
            </select>
            <button type="button" id="near" class="chip" aria-pressed="false">{{ __('ui.near_me') }}</button>
            <label class="chip"><input type="checkbox" name="open_now" value="1"> {{ __('ui.open_now') }}</label>
            <label class="chip"><input type="checkbox" name="available_only" value="1" checked> {{ __('ui.available_only') }}</label>
            <label class="sr" for="sort">{{ __('ui.sort') }}</label>
            <select id="sort" name="sort">
                <option value="distance">{{ __('ui.sort_distance') }}</option>
                <option value="price">{{ __('ui.sort_price') }}</option>
                <option value="availability">{{ __('ui.sort_availability') }}</option>
            </select>
        </div>
    </form>
    <div class="switch" role="group">
        <button type="button" data-show="list" aria-pressed="true">{{ __('ui.list') }}</button>
        <button type="button" data-show="map" aria-pressed="false">{{ __('ui.map') }}</button>
    </div>
    <div class="split" data-view="list">
        <section id="results" aria-label="{{ __('ui.results') }}" aria-live="polite"></section>
        <div id="map" aria-label="{{ __('ui.map') }}"></div>
    </div>
    <p class="fine">{{ __('ui.medical_note') }}</p>
@endsection
@section('scripts')
    @include('partials.map-js')
    <script src="/js/home.js"></script>
@endsection
