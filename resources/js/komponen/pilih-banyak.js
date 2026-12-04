/**
 * Centang banyak baris sekaligus, mis. memilih indikator yang akan
 * diberi PJ yang sama. Setiap kotak pilihan ditandai atribut data-pilih.
 */
export default () => ({
    jumlah: 0,

    init() {
        this.hitung();
    },

    kotak() {
        return Array.from(this.$root.querySelectorAll('input[data-pilih]'));
    },

    gantiSemua(event) {
        const centang = event.target.checked;
        this.kotak().forEach((k) => { k.checked = centang; });
        this.hitung();
    },

    hitung() {
        this.jumlah = this.kotak().filter((k) => k.checked).length;
    },

    get teksJumlah() {
        return this.jumlah === 0 ? 'Belum ada indikator dipilih' : this.jumlah + ' indikator dipilih';
    },

    get tanpaPilihan() {
        return this.jumlah === 0;
    },
});
