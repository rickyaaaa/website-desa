export function adminNewsList() {
    return {
        selection: [],
        deleting: false,
        saving: false,
        init() {
            this.$nextTick(() => {
                const editor = this.$refs.editor;
                if (!editor) return;
                editor.removeAttribute('open');
                editor.showModal();
                editor.querySelector('[aria-invalid="true"]')?.focus();
            });
        },
        startDelete() {
            this.deleting = true;
            this.$nextTick(() => this.$root.querySelector('input[name="ids[]"]')?.focus());
        },
        cancel() {
            this.deleting = false;
            this.selection = [];
            this.$nextTick(() => this.$refs.deleteMode.focus());
        },
    };
}
