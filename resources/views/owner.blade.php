@extends('layouts.panel', ['title' => __('ui.owner'), 'tabs' => ['today' => 'home', 'bookings' => 'bag', 'stock' => 'box', 'logs' => 'list', 'messages' => 'chat', 'pharmacy' => 'store']])
@section('head')
    @include('partials.map-css')
@endsection
@section('scripts')
    <script>window.PC.cities = {{ Illuminate\Support\Js::from($cities->map(fn ($c) => ['value' => $c->id, 'label' => $c->name_ar, 'lat' => (float) $c->latitude, 'lng' => (float) $c->longitude])->values()) }};</script>
    @include('partials.map-js')
    <script src="/js/chart.js"></script>
    <script src="/js/owner.js"></script>
@endsection
