<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-24">
    <div>
        <h5 class="mb-4">{{ $title ?? 'Core' }}</h5>
        @if (!empty($description))
            <p class="mb-0 text-secondary-light">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="d-flex align-items-center gap-2">
            {!! $actions !!}
        </div>
    @endisset
</div>
