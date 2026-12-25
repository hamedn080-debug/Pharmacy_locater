@extends('layouts.app')
@section('title', __('ui.owner'))
@section('head')
    @include('partials.map-css')
@endsection
@section('content')
    <div class="page" id="owner">
        <div class="bar">
            <h1>{{ __('ui.owner') }}</h1>
            <div id="picker" class="actions"></div>
        </div>
        <div id="banner"></div>
        <div class="tabs" id="tabs" hidden>
            <button type="button" data-tab="today">{{ __('ui.tab_today') }}</button>
            <button type="button" data-tab="stock">{{ __('ui.tab_stock') }}</button>
            <button type="button" data-tab="logs">{{ __('ui.tab_logs') }}</button>
            <button type="button" data-tab="messages">{{ __('ui.tab_messages') }}</button>
            <button type="button" data-tab="pharmacy">{{ __('ui.tab_pharmacy') }}</button>
        </div>
        <div id="panel"></div>
    </div>
@endsection
@section('scripts')
    <script>window.PC.cities = {{ Illuminate\Support\Js::from($cities->map(fn ($c) => ['value' => $c->id, 'label' => $c->name_ar, 'lat' => (float) $c->latitude, 'lng' => (float) $c->longitude])->values()) }};</script>
    @include('partials.map-js')
    <script src="/js/owner.js"></script>
@endsection
