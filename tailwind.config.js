import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // UI dibuat terang (light) secara konsisten.
    darkMode: 'class',

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Satu warna aksen untuk seluruh aplikasi. Ganti di sini untuk rebranding.
                brand: colors.emerald,
                // Abu-abu digelapkan satu tingkat agar teks sekunder tetap kontras.
                gray: { ...colors.zinc, 400: colors.zinc[500], 500: colors.zinc[600], 600: colors.zinc[700] },
            },
            boxShadow: {
                xs: '0 1px 2px 0 rgb(0 0 0 / 0.06)',
            },
        },
    },

    plugins: [forms],
};
