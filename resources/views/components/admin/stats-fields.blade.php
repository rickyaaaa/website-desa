@props(['groups', 'values', 'edit' => false])

@foreach ($groups as $group => $fields)
    <fieldset class="admin-stats__group">
        <legend>{{ $group }}</legend>
        <div class="admin-stats__fields">
            @foreach ($fields as $key => $label)
                @php($id = ($edit ? 'edit-stat-' : 'stat-').$key)
                <div class="admin-field">
                    <label for="{{ $id }}">{{ $label }}</label>
                    @if ($edit)
                        <input id="{{ $id }}" name="{{ $key }}" type="number" min="0" max="1000000000" step="{{ $key === 'luas' ? '.01' : '1' }}"
                               value="{{ is_scalar(old($key, $values[$key])) ? old($key, $values[$key]) : '' }}"
                               inputmode="{{ $key === 'luas' ? 'decimal' : 'numeric' }}" class="admin-input" required @if ($key === 'penduduk') autofocus @endif
                               @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
                        @error($key)<p class="admin-form-error" id="{{ $id }}-error">{{ $message }}</p>@enderror
                    @else
                        <output id="{{ $id }}" class="admin-input">{{ $values[$key] === null ? 'Belum tersedia' : number_format((float) $values[$key], $key === 'luas' ? 2 : 0, ',', '.') }}</output>
                    @endif
                </div>
            @endforeach
        </div>
    </fieldset>
@endforeach
