/**
 * Kotak cari untuk menyaring daftar centang yang panjang,
 * mis. daftar pegawai pada pemilihan PJ indikator.
 * Setiap pilihan ditandai atribut data-cari berisi teks yang dicocokkan.
 */
export default () => ({
    kata: '',

    saring() {
        const cari = this.kata.trim().toLowerCase();
        const pilihan = this.$el.querySelectorAll('[data-cari]');

        pilihan.forEach((baris) => {
            const cocok = cari === '' || (baris.dataset.cari || '').includes(cari);
            baris.classList.toggle('hidden', !cocok);
        });
    },
});
