import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            // Design tokens from docs/design.md
            colors: {
                ink: '#111111',
                muted: '#5F5F5F',
                line: '#E6E6E3',
                divider: '#ECECE9',
                field: '#D6D6D2',
                subtle: '#F7F7F5',
                hover: '#F5F5F3',
                danger: '#C2410C',
                cat: {
                    green: '#2FB58F',
                    blue: '#1D7CF2',
                    yellow: '#FFC93C',
                    orange: '#F28C28',
                    pink: '#E8336B',
                    purple: '#9B6BD8',
                },
            },
            fontFamily: {
                sans: ['"Hanken Grotesk"', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
