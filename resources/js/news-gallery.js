export function newsGalleryEditor() {
    let picker;
    return {
        items: [],
        removed: [],
        error: '',
        notice: '',
        init() {
            picker = this.$el.querySelector('#news-gallery-files');
            this.items = JSON.parse(this.$el.dataset.media);
            this.removed = JSON.parse(this.$el.dataset.removed);
        },
        addFiles(event) {
            this.error = '';
            const files = [...event.target.files];
            const pending = this.items.filter(item => !item.id);
            if (pending.length + files.length > 20 || this.items.length + files.length > 100) {
                this.error = 'Maksimal 20 file baru dan 100 media dapat diatur sekali simpan.';
                event.target.value = '';
                return;
            }
            const imageTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const videoTypes = ['video/mp4', 'video/webm'];
            const invalid = files.find(file => {
                const isImage = imageTypes.includes(file.type);
                return !(isImage || videoTypes.includes(file.type)) || file.size > (isImage ? 2 : 20) * 1024 * 1024;
            });
            const total = [...pending.map(item => item.file), ...files].reduce((sum, file) => sum + file.size, 0);
            if (invalid || total > 120 * 1024 * 1024) {
                this.error = invalid
                    ? 'Periksa ' + invalid.name + '. Pilih foto JPG, PNG, WebP maksimal 2 MB atau video MP4, WebM maksimal 20 MB.'
                    : 'Total unggahan galeri maksimal 120 MB sekali simpan.';
                event.target.value = '';
                return;
            }
            for (const file of files) {
                this.items.push({
                    key: 'new-' + crypto.randomUUID(), id: null,
                    type: imageTypes.includes(file.type) ? 'image' : 'video',
                    url: URL.createObjectURL(file), name: file.name, caption: '', file,
                });
            }
            this.notice = files.length + ' file baru ditambahkan. Simpan berita untuk menerbitkannya.';
            event.target.value = '';
        },
        attachFile(input, file) {
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
        },
        move(key, direction) {
            const index = this.items.findIndex(item => item.key === key);
            const destination = index + direction;
            if (destination < 0 || destination >= this.items.length) return;
            const [item] = this.items.splice(index, 1);
            this.items.splice(destination, 0, item);
            this.notice = item.name + ' dipindahkan ke urutan ' + (destination + 1) + '.';
        },
        remove(key) {
            const item = this.items.find(media => media.key === key);
            if (item.id && !window.confirm('Hapus media tersimpan "' + item.name + '" dari galeri setelah berita disimpan?')) return;
            if (item.id) this.removed.push(item.id);
            else URL.revokeObjectURL(item.url);
            this.items = this.items.filter(media => media.key !== key);
            this.notice = item.name + ' dihapus dari susunan galeri. Simpan berita untuk menerapkan perubahan.';
            this.$nextTick(() => picker.focus());
        },
        destroy() {
            for (const item of this.items) {
                if (!item.id) URL.revokeObjectURL(item.url);
            }
        },
    };
}

export function newsGalleryViewer() {
    let trigger;
    return {
        photos: [],
        active: 0,
        init() {
            this.photos = JSON.parse(this.$el.dataset.photos);
        },
        openPhoto(index, button) {
            this.active = index;
            trigger = button;
            this.$refs.viewer.showModal();
        },
        step(direction) {
            this.active = (this.active + direction + this.photos.length) % this.photos.length;
        },
        restoreFocus() {
            trigger?.focus();
        },
    };
}
