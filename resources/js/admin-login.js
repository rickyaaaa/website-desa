export function adminLogin() {
    return {
        visible: false,
        init() {
            if (this.$root.dataset.showError === 'yes') {
                this.$nextTick(() => this.$refs.errorDialog.showModal());
            }
        },
    };
}
