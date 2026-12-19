import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Services/**/*.php',
        './app/Models/Maintenance.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                primary: { ...colors.teal, DEFAULT: '#0D9488' },
                secondary: { ...colors.sky, DEFAULT: '#0284C7' },
                tertiary: { ...colors.emerald, DEFAULT: '#10B981' },
                neutral: { ...colors.slate, DEFAULT: '#0F172A' },

                indigo: colors.teal,
                gray: colors.slate,
            },
        },
    },

    plugins: [forms],
};