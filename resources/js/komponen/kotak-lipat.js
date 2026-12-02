/**
 * Bagian yang bisa dibuka-tutup, mis. form "Kembalikan ke draf"
 * atau form "Tambah kelompok".
 * Keadaan awal dibaca dari atribut data-terbuka pada elemen pembungkus.
 */
export default () => ({
    terbuka: false,

    init() {
        this.terbuka = this.$el.dataset.terbuka === 'ya';
    },

    get kelasIsi() {
        return this.terbuka ? '' : 'hidden';
    },

    ganti() {
        this.terbuka = !this.terbuka;
    },

    tutup() {
        this.terbuka = false;
    },
});
