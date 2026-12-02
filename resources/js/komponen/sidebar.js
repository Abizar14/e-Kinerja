/**
 * Laci menu samping untuk layar kecil (< 820px).
 * Ditutup dengan tombol Esc atau dengan mengeklik area gelap di luarnya.
 *
 * Tampil-sembunyi dilakukan dengan menukar kelas Tailwind, bukan atribut
 * style sebaris, karena CSP hanya mengizinkan style dari 'self'.
 */
export default () => ({
    terbuka: false,

    get kelasLaci() {
        return this.terbuka ? 'translate-x-0' : '-translate-x-full';
    },

    get kelasLatarGelap() {
        return this.terbuka ? '' : 'hidden';
    },

    buka() {
        this.terbuka = true;
    },

    tutup() {
        this.terbuka = false;
    },

    ganti() {
        this.terbuka = !this.terbuka;
    },
});
