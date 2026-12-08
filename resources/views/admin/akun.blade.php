<x-admin.layout title="Akun">
    <section class="admin-budget admin-account" aria-labelledby="admin-akun-title">
        <header class="admin-page-heading">
            <div>
                <h1 id="admin-akun-title">AKUN</h1>
                <p>Masuk sebagai <strong>{{ $user->username }}</strong></p>
            </div>
        </header>

        <form class="admin-budget__fields" method="post" action="{{ route('admin.akun.password') }}">
            @csrf
            @method('PUT')
            <h2 class="admin-account__title">Ganti Password</h2>
            @if (session('account_status'))<p class="admin-form-notice" role="status">{{ session('account_status') }}</p>@endif
            <input type="text" name="username" value="{{ $user->username }}" autocomplete="username" hidden>

            @foreach ([
                'current_password' => ['Password saat ini', 'current-password', null],
                'password' => ['Password baru', 'new-password', 'Minimal 8 karakter.'],
                'password_confirmation' => ['Ulangi password baru', 'new-password', null],
            ] as $name => [$label, $autocomplete, $hint])
                @php($describedBy = trim(($hint ? "akun-{$name}-hint " : '').($errors->has($name) ? "akun-{$name}-error" : '')))
                <div class="admin-field">
                    <label for="akun-{{ $name }}">{{ $label }}</label>
                    <div class="admin-account__password" x-data="{ visible: false }">
                        <input id="akun-{{ $name }}" class="admin-input" type="password" name="{{ $name }}" autocomplete="{{ $autocomplete }}" maxlength="128" required
                               x-bind:type="visible ? 'text' : 'password'"
                               @if ($name !== 'current_password') minlength="8" @endif
                               @error($name) aria-invalid="true" @enderror
                               @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
                        <button class="admin-account__toggle" type="button" x-on:click="visible = !visible" aria-controls="akun-{{ $name }}"
                                aria-pressed="false" x-bind:aria-pressed="visible.toString()" hidden x-bind:hidden="false"
                                aria-label="Tampilkan {{ strtolower($label) }}"
                                x-bind:aria-label="(visible ? 'Sembunyikan' : 'Tampilkan') + ' {{ strtolower($label) }}'">
                            <img src="{{ asset('images/admin/login/mata.webp') }}" alt="" width="26" height="24">
                        </button>
                    </div>
                    @if ($hint)<p id="akun-{{ $name }}-hint" class="admin-account__hint">{{ $hint }}</p>@endif
                    @error($name)<p class="admin-form-error" id="akun-{{ $name }}-error">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <button class="admin-button admin-account__save" type="submit">Simpan Password</button>
        </form>
    </section>
</x-admin.layout>
