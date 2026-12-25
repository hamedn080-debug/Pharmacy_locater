@extends('layouts.app', ['title' => __('ui.account'), 'page' => 'page-account'])
@section('content')
    <div class="page" id="account">
        <h1>{{ __('ui.account') }}</h1>
        @if (auth()->user()->hasPermission('reservations.create'))
            <section id="reservations-section">
                <h2>{{ __('ui.my_reservations') }}</h2>
                <div id="reservations"></div>
            </section>
            <section>
                <h2>{{ __('ui.my_alerts') }}</h2>
                <div id="requests"></div>
            </section>
        @endif
        <section>
            <h2>{{ __('ui.my_notifications') }}</h2>
            <div id="notifications"></div>
        </section>
    </div>
@endsection
@section('scripts')
    <script src="/js/barcode.js"></script>
    <script src="/js/account.js"></script>
@endsection
