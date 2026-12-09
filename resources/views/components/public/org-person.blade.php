@props(['official'])
<div class="org-chart__person">
    @if ($official->photo_path)
        <img src="{{ asset('storage/'.$official->photo_path) }}" alt="" width="56" height="56" loading="lazy">
    @endif
    <div>
        @if (filled($official->name))
            <strong>{{ $official->name }}</strong><span>{{ $official->position }}</span>
        @else
            <strong>{{ $official->position }}</strong>
        @endif
    </div>
</div>
