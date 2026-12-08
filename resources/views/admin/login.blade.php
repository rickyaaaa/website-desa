<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin | Desa Sepang</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="admin-login" x-data="adminLogin" data-show-error="{{ $errors->any() ? 'yes' : 'no' }}">
        <header class="admin-login__heading">
            <h1>Selamat Datang<br>Sistem Informasi Desa Sepang</h1>
            <div class="admin-login__identity">
                <img src="{{ asset('images/admin/login/lambang.webp') }}" alt="Lambang Kabupaten Manggarai Barat" width="138" height="153" fetchpriority="high">
                <p>Kabupaten Manggarai Barat<br>Kecamatan Boleng<br>Desa Sepang</p>
            </div>
        </header>

        <form class="admin-login__form" method="post" action="{{ route('admin.login.store') }}">
            @csrf
            <div class="admin-field">
                <label for="username">Username</label>
                <div class="admin-login__input">
                    <img src="{{ asset('images/admin/login/pengguna.webp') }}" alt="" width="24" height="24">
                    <input id="username" name="username" class="admin-input" required maxlength="80" autocomplete="username" autocapitalize="none" spellcheck="false"
                           value="{{ is_string(old('username')) ? old('username') : '' }}" x-ref="username">
                </div>
            </div>
            <div class="admin-field">
                <label for="password">Password</label>
                <div class="admin-login__input">
                    <img src="{{ asset('images/admin/login/kunci.webp') }}" alt="" width="24" height="24">
                    <input id="password" name="password" type="password" class="admin-input" required maxlength="128" autocomplete="current-password"
                           x-bind:type="visible ? 'text' : 'password'">
                    <button class="admin-login__toggle admin-eye" type="button" x-on:click="visible = !visible" aria-controls="password"
                            aria-pressed="false" x-bind:aria-pressed="visible.toString()"
                            x-bind:aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password">
                        <x-admin.password-eye />
                    </button>
                </div>
            </div>
            @if ($errors->any())<noscript><p class="admin-login__error" role="alert">{{ $errors->first() }}</p></noscript>@endif
            <button class="admin-login__submit" type="submit">Masuk</button>
        </form>
        @if ($errors->any())
            <dialog class="admin-dialog admin-login__failed" x-ref="errorDialog" x-on:close="$refs.username.focus()" aria-labelledby="login-error-title">
                <h2 id="login-error-title">Login gagal</h2>
                <p>{{ $errors->first() }}</p>
                <span class="admin-login__failed-icon" aria-hidden="true">×</span>
                <button class="admin-login__submit" type="button" x-on:click="$refs.errorDialog.close()" autofocus>Coba lagi</button>
            </dialog>
        @endif
    </main>
</body>
</html>
