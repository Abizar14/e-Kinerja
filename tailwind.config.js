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
                    DEFAULT: '#0E8F7E',
                    muda: '#E4F6F2',
                    tua: '#0A6B5F',
                    terang: '#14B8A6',
                },
                sidebar: {
                    DEFAULT: '#0B3D3A',
                    terang: '#13524D',
                    gelap: '#072B29',
                },
                aksen: '#E0A526',
                latar: '#F1F6F5',
                kartu: '#FFFFFF',
                garis: '#E2EBE9',
                teks: '#14302C',
                redup: '#5A6E6A',

                // Status capaian (PRD R4)
                tercapai: { DEFAULT: '#1E8A4C', latar: '#E5F5EC' },
                mendekati: { DEFAULT: '#B7791F', latar: '#FDF3E1' },
                kurang: { DEFAULT: '#C53030', latar: '#FCE8E8' },
                info: { DEFAULT: '#2B6CB0', latar: '#E8F1FB' },

                // Warna modul
                spm: '#2B6CB0',
                pkp: '#6B46C1',
                mutu: '#0E8F7E',
                bok: '#C05621',
            },

            boxShadow: {
                lembut: '0 1px 2px rgba(16, 48, 44, 0.04), 0 4px 16px -4px rgba(16, 48, 44, 0.08)',
                angkat: '0 2px 4px rgba(16, 48, 44, 0.06), 0 12px 28px -8px rgba(16, 48, 44, 0.18)',
                tombol: '0 1px 2px rgba(10, 107, 95, 0.2), 0 4px 12px -2px rgba(14, 143, 126, 0.35)',
            },

            fontSize: {
                judul: ['24px', { lineHeight: '32px', fontWeight: '700', letterSpacing: '-0.01em' }],
                kartu: ['16px', { lineHeight: '24px', fontWeight: '600' }],
                isi: ['14px', { lineHeight: '22px' }],
                tabel: ['13px', { lineHeight: '20px' }],
            },

            borderRadius: {
                kartu: '16px',
            },

            spacing: {
                sidebar: '248px',
            },
        },
    },

    plugins: [forms],
};
