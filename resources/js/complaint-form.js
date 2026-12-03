const requiredMessages = {
    nama: 'Isi nama Anda.',
    email: 'Isi alamat email Anda.',
    telepon: 'Isi nomor telepon Anda.',
    kategori: 'Pilih kategori pengaduan.',
    keluhan: 'Tulis keluhan yang ingin Anda sampaikan.',
};

function fieldError(field) {
    const value = field.value.trim();
    if (!value) return requiredMessages[field.name];
    if (field.name === 'email' && field.validity.typeMismatch) return 'Masukkan alamat email yang valid.';
    if (field.name === 'telepon') {
        const digits = value.replace(/[^0-9]/g, '');
        if (!/^\+?[0-9][0-9 ()-]*$/.test(value) || digits.length < 8 || digits.length > 15) {
            return 'Masukkan nomor telepon berisi 8 sampai 15 angka.';
        }
    }
    return '';
}

export function complaintForm() {
    return {
        errors: {},
        submitting: false,
        init() {
            const messages = JSON.parse(this.$root.dataset.fieldErrors);
            this.errors = Object.fromEntries(Object.entries(messages).map(([field, errors]) => [field, errors[0]]));
        },
        retryField(field) {
            if (this.errors[field.name]) this.errors[field.name] = fieldError(field);
        },
        submit(event) {
            if (this.submitting) {
                event.preventDefault();
                return;
            }
            const form = event.currentTarget;
            this.errors = {};
            let firstInvalid;

            for (const name of Object.keys(requiredMessages)) {
                const field = form.elements.namedItem(name);
                const error = fieldError(field);
                if (!error) continue;

                this.errors[name] = error;
                firstInvalid ??= field;
            }
            const photo = form.elements.namedItem('foto');
            if (!photo.validity.valid) firstInvalid ??= photo;
            if (firstInvalid) {
                event.preventDefault();
                this.$nextTick(() => firstInvalid.focus());
                return;
            }
            this.submitting = true;
        },
    };
}
