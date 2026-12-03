export function adminMenu() {
    const desktop = window.matchMedia('(width >= 52rem)');
    let resize;

    return {
        open: desktop.matches,
        init() {
            resize = event => { this.open = event.matches; };
            desktop.addEventListener('change', resize);
        },
        destroy() {
            desktop.removeEventListener('change', resize);
        },
        close() {
            if (!this.open || desktop.matches || document.querySelector('dialog[open]')) return;
            this.open = false;
            this.$refs.toggle.focus();
        },
    };
}

export function adminEditor() {
    return {
        init() {
            if (this.$root.dataset.openEditor === 'yes') this.$nextTick(() => this.startEdit());
        },
        startEdit() {
            this.$refs.editForm.reset();
            this.$refs.dialog.showModal();
            this.$refs.editForm.querySelector('[aria-invalid="true"]')?.focus();
        },
    };
}

export function imagePreview() {
    return {
        imageUrl: '',
        imageError: '',
        previewImage(event) {
            const input = event.currentTarget;
            const file = input.files[0];
            if (!file) return;

            this.imageError = '';
            if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024) {
                this.imageError = 'Pilih gambar JPG atau PNG berukuran maksimal 2 MB.';
                input.value = '';
                return;
            }

            if (this.imageUrl) URL.revokeObjectURL(this.imageUrl);
            this.imageUrl = URL.createObjectURL(file);
        },
        resetImage() {
            if (this.imageUrl) URL.revokeObjectURL(this.imageUrl);
            this.imageUrl = '';
            this.imageError = '';
        },
        destroy() {
            this.resetImage();
        },
    };
}

export function budgetEditor() {
    return { ...adminEditor(), ...imagePreview() };
}

export function budgetPdfUpload() {
    return {
        error: '',
        sending: false,
        selection: '',
        init() {
            this.error = this.$root.dataset.uploadError;
        },
        select(event) {
            const input = event.target;
            const file = input.files[0];
            this.error = '';
            this.selection = '';
            if (file) {
                if (!/\.pdf$/i.test(file.name)) this.error = 'Pilih file dengan ekstensi .pdf.';
                else if (file.size > 5 * 1024 * 1024) this.error = 'Ukuran PDF maksimal 5 MB.';
                else this.selection = file.name;
            }
            input.setCustomValidity(this.error);
        },
        submit(event) {
            if (this.sending) event.preventDefault();
            else this.sending = true;
        },
    };
}

