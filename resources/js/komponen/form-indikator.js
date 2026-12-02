/**
 * Menyembunyikan kolom yang tidak dipakai pada form indikator.
 *   rasio_bulanan      -> pembilang, penyebut, dan target
 *   kumulatif_sasaran  -> pembilang, penyebut, target, dan sasaran
 *   skor               -> tidak memakai ketiganya (nilai 0/4/7/10)
 *
 * Nilai awal dibaca dari elemen <select> bertanda data-peran="tipe".
 */
export default () => ({
    tipe: 'rasio_bulanan',

    init() {
        const pilihan = this.$el.querySelector('[data-peran="tipe"]');

        if (pilihan) {
            this.tipe = pilihan.value;
        }
    },

    get kelasPembilang() {
        return this.tipe === 'rasio_bulanan' || this.tipe === 'kumulatif_sasaran' ? '' : 'hidden';
    },

    get kelasSasaran() {
        return this.tipe === 'kumulatif_sasaran' ? '' : 'hidden';
    },

    get kelasCatatanSkor() {
        return this.tipe === 'skor' ? '' : 'hidden';
    },
});
