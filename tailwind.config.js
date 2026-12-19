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
                    400: '#7DA05E',
                    500: '#56753C', // Verde bosque artesanal (contraste 5.24:1 sobre blanco)
                    600: '#486331',
                    700: '#3A5027',
                    800: '#2E3F1F',
                    900: '#262E1F', // Texto cálido marrón-oliva (nunca negro frío)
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
                    400: '#CE6B43',
                    500: '#B54D26', // Terracota barro (contraste 5.18:1 sobre blanco)
                    600: '#993E1C',
                    700: '#7B3116',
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
