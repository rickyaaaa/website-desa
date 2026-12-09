@props(['record', 'id' => 'edit-tahun'])
{{-- Kolom tahun di dalam formulir edit. record_id kosong berarti membuat data tahun baru. --}}
<input type="hidden" name="record_id" value="{{ $record->exists ? $record->getKey() : '' }}">
@if (request()->boolean('koreksi'))<input type="hidden" name="koreksi" value="1">@endif
<div {{ $attributes->class('admin-field') }}>
    <label for="{{ $id }}">Tahun Data</label>
    <input id="{{ $id }}" class="admin-input" type="number" name="year" inputmode="numeric" required
           min="{{ $record::MIN_YEAR }}" max="{{ $record::MAX_YEAR }}" value="{{ old('year', $record->year) }}"
           @error('year') aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
    @error('year')<p class="admin-form-error" id="{{ $id }}-error">{{ $message }}</p>@enderror
    @error('record_id')<p class="admin-form-error" role="alert">{{ $message }}</p>@enderror
</div>
