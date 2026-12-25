@extends('layouts.app', ['title' => __('ui.tagline'), 'page' => 'page-home'])
@section('head')
    @include('partials.map-css')
@endsection
@section('content')
    <form id="search" class="search" role="search">
        <h1>{{ __('ui.tagline') }}</h1>
        <div class="search-row">
            <svg class="i"><use href="#i-search"/></svg>
            <label class="sr" for="q">{{ __('ui.search_label') }}</label>
            <input id="q" name="q" type="search" minlength="2" maxlength="100" autocomplete="off" enterkeyhint="search"
                   placeholder="{{ __('ui.search_hint') }}">
            <button class="primary">{{ __('ui.search') }}</button>
        </div>
        <div class="filters">
            <button type="button" id="near" class="chip" aria-pressed="false"><svg class="i"><use href="#i-route"/></svg>{{ __('ui.near_me') }}</button>
            <label class="sr" for="city">{{ __('ui.city') }}</label>
            <select id="city" name="city_id" class="chip">
                <option value="">{{ __('ui.all_cities') }}</option>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}">{{ $city->name_ar }}</option>
                @endforeach
            </select>
            <label class="chip"><input type="checkbox" name="open_now" value="1"><svg class="i"><use href="#i-clock"/></svg>{{ __('ui.open_now') }}</label>
            <label class="chip"><input type="checkbox" name="available_only" value="1" checked><svg class="i"><use href="#i-check"/></svg>{{ __('ui.available_only') }}</label>
            <label class="sr" for="sort">{{ __('ui.sort') }}</label>
            <select id="sort" name="sort" class="chip">
                <option value="distance">{{ __('ui.sort_distance') }}</option>
                <option value="price">{{ __('ui.sort_price') }}</option>
                <option value="availability">{{ __('ui.sort_availability') }}</option>
            </select>
        </div>
    </form>
    <div class="split">
        <div id="map" aria-label="{{ __('ui.map') }}"></div>
        <div class="sheet">
            <section id="results" aria-label="{{ __('ui.results') }}" aria-live="polite"></section>
            <p class="fine">{{ __('ui.medical_note') }}</p>
        </div>
    </div>
@endsection
@section('scripts')
    @include('partials.map-js')
    <script src="/js/barcode.js"></script>
    <script src="/js/home.js"></script>
@endsection
