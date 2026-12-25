@extends('layouts.app')
@section('title', __('ui.account'))
@section('content')
    <div class="page" id="account">
        <h1>{{ __('ui.account') }}</h1>
        @if (auth()->user()->hasPermission('reservations.create'))
            <section>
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
    <script src="/js/account.js"></script>
@endsection
