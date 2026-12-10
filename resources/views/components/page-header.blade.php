@props(['title', 'description', 'meta' => null])
<div class="page-header">
    <div class="page-header-copy">
        @if ($meta)
            <p class="page-header-meta">{{ $meta }}</p>
        @endif
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
    </div>
    @if (trim($slot) !== '')
        <div class="page-header-actions">{{ $slot }}</div>
    @endif
</div>
