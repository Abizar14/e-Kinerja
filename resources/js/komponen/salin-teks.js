/**
 * Tombol "Salin": menyalin isi atribut data-salin ke papan klip.
 * Bila peramban menolak, teks pada elemen data-sasaran dipilih
 * supaya tetap bisa disalin dengan papan tuts.
 */
export default () => ({
    tersalin: false,

    get labelTombol() {
        return this.tersalin ? 'Tersalin' : 'Salin';
    },

    async salin() {
        const teks = this.$el.dataset.salin || '';

        try {
            await navigator.clipboard.writeText(teks);
        } catch (e) {
            const sasaran = document.getElementById(this.$el.dataset.sasaran || '');

            if (sasaran) {
                const pilihan = window.getSelection();
                const rentang = document.createRange();
                rentang.selectNodeContents(sasaran);
                pilihan.removeAllRanges();
                pilihan.addRange(rentang);
            }
        }

        this.tersalin = true;
        window.setTimeout(() => {
            this.tersalin = false;
        }, 2000);
    },
});
