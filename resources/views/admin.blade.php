@extends('layouts.panel', ['title' => __('ui.admin_title'), 'tabs' => ['overview' => 'chart', 'reviews' => 'store', 'medicines' => 'capsule', 'users' => 'user']])
@section('scripts')
    <script src="/js/chart.js"></script>
    <script src="/js/admin.js"></script>
@endsection
