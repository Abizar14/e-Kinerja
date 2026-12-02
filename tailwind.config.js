import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Token warna dan huruf aplikasi e-Kinerja Puskesmas.
 * Semua warna dipakai lewat nama ini, jangan menulis hex langsung di Blade.
 */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            // Titik ganti tata letak: di bawah 820px menu samping menjadi laci.
            screens: {
                menu: '820px',
            },

            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                primer: {
                    DEFAULT: '#0F766E',
                    muda: '#E6F4F1',
                    tua: '#0B5C56',
                },
                sidebar: {
                    DEFAULT: '#134E48',
                    terang: '#1B655D',
                },
                aksen: '#E0A526',
                latar: '#F4F6F5',
                kartu: '#FFFFFF',
                garis: '#DDE3E1',
                teks: '#1A2B28',
                redup: '#5D6D69',

                // Status capaian
                tercapai: { DEFAULT: '#1E8A4C', latar: '#E5F5EC' },
                mendekati: { DEFAULT: '#B7791F', latar: '#FDF3E1' },
                kurang: { DEFAULT: '#C53030', latar: '#FCE8E8' },
                info: { DEFAULT: '#2B6CB0', latar: '#E8F1FB' },

                // Warna modul
                spm: '#2B6CB0',
                pkp: '#6B46C1',
                mutu: '#0F766E',
                bok: '#C05621',
            },

            fontSize: {
                judul: ['22px', { lineHeight: '30px', fontWeight: '600' }],
                kartu: ['16px', { lineHeight: '24px', fontWeight: '600' }],
                isi: ['14px', { lineHeight: '22px' }],
                tabel: ['13px', { lineHeight: '20px' }],
            },

            borderRadius: {
                kartu: '12px',
            },

            spacing: {
                sidebar: '248px',
            },
        },
    },

    plugins: [forms],
};
