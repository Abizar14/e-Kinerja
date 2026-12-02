/** Menu kecil di kanan atas: ganti sandi dan keluar. */
export default () => ({
    terbuka: false,

    get kelasPanel() {
        return this.terbuka ? '' : 'hidden';
    },

    ganti() {
        this.terbuka = !this.terbuka;
    },

    tutup() {
        this.terbuka = false;
    },
});
