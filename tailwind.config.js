import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                sage: {
                    50: '#F4F8EF',
                    100: '#E6F0DC',
                    200: '#CEE1BB',
                    300: '#AFCB93',
                    400: '#8AB068',
                    500: '#6B8E4E', // Verde pistacho/oliva luminoso artesanal
                    600: '#56753C',
                    700: '#425B2E',
                    800: '#334624',
                    900: '#2C3325', // Texto cálido marrón-oliva (nunca negro frío)
                },
                honey: {
                    50: '#FFF9EC',
                    100: '#FDEECC',
                    200: '#FADA96',
                    300: '#F2C05C',
                    400: '#E5A032', // Mostaza miel alegre
                    500: '#CF881E',
                },
                terracotta: {
                    50: '#FDF3EE',
                    100: '#F9E1D4',
                    200: '#F2C1A8',
                    400: '#D97B54',
                    500: '#C45B33', // Terracota barro (precios y CTAs)
                    600: '#A64723',
                    700: '#84371A',
                },
                cream: {
                    50: '#FFFDF9',  // Blanco marfil luminoso
                    100: '#FAF3E6', // Fondo crema cálido artesanal
                    200: '#F2E4CC',
                    300: '#EAD3AE',
                },
            },
            fontFamily: {
                serif: ['"Fraunces"', 'Georgia', 'serif'],
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                script: ['"Dancing Script"', 'cursive'],
            },
            boxShadow: {
                soft: '0 14px 36px -12px rgba(66, 91, 46, 0.12)',
                card: '0 6px 22px -6px rgba(66, 91, 46, 0.09)',
            },
        },
    },
    plugins: [forms],
};
