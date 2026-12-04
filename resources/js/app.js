/**
 * Berkas JavaScript utama.
 *
 * Aplikasi memakai Alpine versi CSP (@alpinejs/csp) karena header
 * Content-Security-Policy hanya mengizinkan script dari 'self'.
 * Pada versi CSP, atribut Alpine di HTML hanya boleh berisi nama properti
 * atau nama method, bukan tulisan JavaScript bebas.
 */
import Alpine from '@alpinejs/csp';

import sidebar from './komponen/sidebar';
import menuAkun from './komponen/menu-akun';
import formIndikator from './komponen/form-indikator';
import salinTeks from './komponen/salin-teks';
import kotakLipat from './komponen/kotak-lipat';
import saringDaftar from './komponen/saring-daftar';
import pilihBanyak from './komponen/pilih-banyak';
import cetak from './komponen/cetak';

Alpine.data('sidebar', sidebar);
Alpine.data('menuAkun', menuAkun);
Alpine.data('formIndikator', formIndikator);
Alpine.data('salinTeks', salinTeks);
Alpine.data('kotakLipat', kotakLipat);
Alpine.data('saringDaftar', saringDaftar);
Alpine.data('pilihBanyak', pilihBanyak);
Alpine.data('cetak', cetak);

window.Alpine = Alpine;
Alpine.start();
