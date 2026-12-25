@extends('layouts.app', ['title' => __('ui.tagline'), 'page' => 'page-home'])
@section('head')
    @include('partials.map-css')
@endsection
@section('content')
    @include('partials.map-filter')
    <section class="hero">
        <i class="glass g1"></i><i class="glass g2"></i><i class="glass g3"></i><i class="glass g4"></i>
        <svg class="waves" viewBox="0 0 1600 420" preserveAspectRatio="none" aria-hidden="true"><path d="M0 330C260 210 420 400 760 330S1240 120 1600 210"/><path d="M0 390C300 330 520 250 860 340s520-60 740-250"/><path d="M0 250C240 330 420 260 700 380s620-90 900-60"/></svg>
        <p class="hero-name"><img src="/img/logo.svg" alt="" width="118" height="118">{{ __('ui.app') }}</p>
        <p class="hero-line">{{ __('ui.slogan') }}</p>
        <p class="hero-pills"><span>{{ __('ui.pill_admin') }}</span><span>{{ __('ui.pill_phone') }}</span><span>{{ __('ui.pill_system') }}</span></p>
    </section>
    <form id="search" class="search" role="search">
        <h1>{{ __('ui.tagline') }}</h1>
        <div class="search-row">
            <button class="round" aria-label="{{ __('ui.search') }}"><svg class="i"><use href="#i-search"/></svg></button>
            <label class="sr" for="q">{{ __('ui.search_label') }}</label>
            <input id="q" name="q" type="search" minlength="2" maxlength="100" autocomplete="off" enterkeyhint="search" placeholder="{{ __('ui.search_hint') }}">
        </div>
        <div class="chips">
            <button type="button" id="open-filters" class="chip violet"><svg class="i"><use href="#i-sliders"/></svg><span id="city-name">{{ __('ui.all_cities') }}</span></button>
            <button type="button" id="near" class="chip coral" aria-pressed="false"><svg class="i"><use href="#i-clock"/></svg>{{ __('ui.near_me') }}</button>
        </div>
        <dialog id="filters" aria-label="{{ __('ui.filters') }}">
            <div class="dialog-head"><h2>{{ __('ui.filters') }}</h2><button type="button" class="round" data-close aria-label="{{ __('js.close') }}"><svg class="i"><use href="#i-close"/></svg></button></div>
            <label>{{ __('ui.city') }}
                <select name="city_id">
                    <option value="">{{ __('ui.all_cities') }}</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city->id }}">{{ $city->name_ar }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ui.sort') }}
                <select name="sort">
                    <option value="distance">{{ __('ui.sort_distance') }}</option>
                    <option value="price">{{ __('ui.sort_price') }}</option>
                    <option value="availability">{{ __('ui.sort_availability') }}</option>
                </select>
            </label>
            <label class="check"><input type="checkbox" name="open_now" value="1"> {{ __('ui.open_now') }}</label>
            <label class="check"><input type="checkbox" name="available_only" value="1" checked> {{ __('ui.available_only') }}</label>
            <button type="button" class="primary wide" data-close>{{ __('ui.show_results') }}</button>
        </dialog>
    </form>
    <div class="split">
        <div class="map-box">
            <div id="map" aria-label="{{ __('ui.map') }}"></div>
            <button type="button" id="locate" class="round" aria-label="{{ __('ui.near_me') }}"><svg class="i"><use href="#i-locate"/></svg></button>
        </div>
        <div class="sheet">
            <section id="results" aria-label="{{ __('ui.results') }}" aria-live="polite"></section>
            <section id="detail" hidden></section>
            <p class="fine">{{ __('ui.medical_note') }}</p>
        </div>
    </div>
@endsection
@section('scripts')
    <script src="/js/barcode.js"></script>
    @include('partials.map-js')
    <script src="/js/home.js"></script>
@endsection
