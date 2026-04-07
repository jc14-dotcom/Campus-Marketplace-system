import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import flowbite from 'flowbite/plugin';

const brandPaletteScale = {
    50: 'rgb(var(--brand-emerald-50) / <alpha-value>)',
    100: 'rgb(var(--brand-emerald-100) / <alpha-value>)',
    200: 'rgb(var(--brand-emerald-200) / <alpha-value>)',
    300: 'rgb(var(--brand-emerald-300) / <alpha-value>)',
    400: 'rgb(var(--brand-emerald-400) / <alpha-value>)',
    500: 'rgb(var(--brand-emerald-500) / <alpha-value>)',
    600: 'rgb(var(--brand-emerald-600) / <alpha-value>)',
    700: 'rgb(var(--brand-emerald-700) / <alpha-value>)',
    800: 'rgb(var(--brand-emerald-800) / <alpha-value>)',
    900: 'rgb(var(--brand-emerald-900) / <alpha-value>)',
    950: 'rgb(var(--brand-emerald-950) / <alpha-value>)',
};

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './resources/js/**/*.vue',
        './node_modules/flowbite/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Keep existing emerald/green utility classes, but bind them to runtime theme variables.
                emerald: brandPaletteScale,
                green: brandPaletteScale,
            },
        },
    },
    plugins: [forms, flowbite],
};
