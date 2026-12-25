@extends('layouts.app')
@section('title', __('ui.admin'))
@section('content')
    <div class="page" id="admin">
        <h1>{{ __('ui.admin') }}</h1>
        <div class="tabs" id="tabs">
            <button type="button" data-tab="reviews">{{ __('ui.tab_reviews') }}</button>
            <button type="button" data-tab="medicines">{{ __('ui.tab_medicines') }}</button>
            <button type="button" data-tab="users">{{ __('ui.tab_users') }}</button>
            <button type="button" data-tab="overview">{{ __('ui.tab_overview') }}</button>
        </div>
        <div id="panel"></div>
    </div>
@endsection
@section('scripts')
    <script src="/js/admin.js"></script>
@endsection
