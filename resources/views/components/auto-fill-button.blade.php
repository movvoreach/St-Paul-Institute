@props(['kind', 'options' => []])

@if (config('demo.auto_fill_enabled'))
    @once
        <script defer src="{{ asset('backend/dist/js/auto-fill.js') }}?v={{ filemtime(public_path('backend/dist/js/auto-fill.js')) }}"></script>
    @endonce
    <div class="my-2 px-2" data-demo-tools>
        <button type="button" class="btn btn-sm btn-outline-primary" data-auto-fill="{{ $kind }}"
                data-options="{{ json_encode($options) }}" title="Fill empty fields only">
            <i class="fas fa-magic mr-1" aria-hidden="true"></i> Auto Fill
        </button>
        <small role="status" class="ml-1 text-muted"></small>
    </div>
@endif
