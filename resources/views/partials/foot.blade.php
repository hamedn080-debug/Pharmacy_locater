<noscript><p class="notice">{{ __('ui.needs_js') }}</p></noscript>
<div id="toasts" role="status" aria-live="polite"></div>
<script>
    window.PC = {
        t: {{ Illuminate\Support\Js::from(__('js')) }},
        role: {{ Illuminate\Support\Js::from(auth()->user()?->role->name) }},
        rules: {{ Illuminate\Support\Js::from(['max_units' => config('pharmaconnect.max_units_per_hold'), 'hold_minutes' => config('pharmaconnect.hold_minutes')]) }},
    };
</script>
<script src="/js/app.js"></script>
