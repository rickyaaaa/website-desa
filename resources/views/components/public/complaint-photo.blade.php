<div class="complaints-field complaints-field--photo" x-data="complaintPhoto" data-photo-error="{{ $errors->first('foto') }}">
    <p>Lampirkan Foto <small>(opsional)</small></p>
    <p id="pengaduan-foto-hint" class="complaints-field__hint">Pilih satu foto JPG atau PNG, maksimal 2 MB.</p>
    <div class="complaints-form__photo">
        <p x-show="!preview">Belum ada foto</p>
        <template x-if="preview">
            <div class="complaints-form__preview">
                <img :src="preview" alt="Pratinjau foto lampiran" width="320" height="144" x-on:error="reject('Foto tidak dapat dibuka. Pilih foto lain.')">
                <p x-text="fileName"></p>
                <button type="button" x-on:click="remove()">Hapus foto</button>
            </div>
        </template>
    </div>
    <input id="pengaduan-foto" name="foto" class="sr-only" type="file" accept="image/jpeg,image/png" x-ref="photo"
           aria-describedby="pengaduan-foto-hint pengaduan-foto-error" x-bind:aria-invalid="error ? 'true' : null" x-on:change="select()">
    <label for="pengaduan-foto" class="complaints-button complaints-button--blue">Gambar<span class="sr-only"> lampiran pengaduan</span></label>
    <p id="pengaduan-foto-error" class="complaints-field__error" aria-live="polite" x-text="error">{{ $errors->first('foto') }}</p>
    <template x-if="error"><button class="complaints-photo__skip" type="button" x-on:click="remove()">Lanjut tanpa foto</button></template>
</div>
