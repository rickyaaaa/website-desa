const maximumBytes = 2 * 1024 * 1024;

export function complaintPhoto() {
    return {
        preview: '',
        fileName: '',
        error: '',
        init() {
            this.error = this.$root.dataset.photoError;
        },
        select() {
            const input = this.$refs.photo;
            const file = input.files[0];
            if (!file) return;

            if (!/\.(jpe?g|png)$/i.test(file.name) || (file.type && !['image/jpeg', 'image/png'].includes(file.type))) {
                this.reject('Gunakan foto berformat JPG atau PNG.');
                return;
            }
            if (file.size > maximumBytes) {
                this.reject('Ukuran foto maksimal 2 MB.');
                return;
            }

            this.clearPreview();
            this.error = '';
            input.setCustomValidity('');
            this.fileName = file.name;
            this.preview = URL.createObjectURL(file);
        },
        reject(message) {
            this.clearPreview();
            this.$refs.photo.value = '';
            this.$refs.photo.setCustomValidity(message);
            this.error = message;
        },
        remove() {
            this.clearPreview();
            const input = this.$refs.photo;
            input.value = '';
            input.setCustomValidity('');
            this.error = '';
            input.focus();
        },
        clearPreview() {
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = '';
            this.fileName = '';
        },
        destroy() {
            this.clearPreview();
        },
    };
}
