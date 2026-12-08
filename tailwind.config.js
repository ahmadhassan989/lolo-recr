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
            fontFamily: {
                sans: ['"Space Grotesk"', 'Alexandria', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                ark: '4px 4px 0 #25304b',
                'ark-sm': '3px 3px 0 #9ca5c4',
            },
            colors: {
                ark: {
                    navy: '#25304b',
                    ink: '#1a2236',
                    primary: '#9ca5c4',
                    pink: '#fcc9ce',
                    soft: '#e3e8f4',
                    muted: '#53607b',
                    divider: '#cbd1e1',
                    bg: '#f4f6fb',
                },
            },
        },
    },

    plugins: [forms],
};
