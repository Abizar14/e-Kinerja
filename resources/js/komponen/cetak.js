/** Tombol cetak halaman (juga dipakai untuk "Simpan sebagai PDF" di browser). */
export default () => ({
    cetak() {
        window.print();
    },
});
