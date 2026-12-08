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
                    50: '#F4F7F1',
                    100: '#E6ECE0',
                    200: '#CDD9C2',
                    300: '#AABF99',
                    400: '#859E72',
                    500: '#657856', // Verde principal del logo
                    600: '#546546',
                    700: '#3D4B33',
                    800: '#2A3623', // Verde oscuro interior de la olla
                    900: '#1D2618',
                },
                terracotta: {
                    50: '#FBF4EF',
                    100: '#F5E4D7',
                    400: '#C48157',
                    500: '#A8643B', // Terracota de la olla
                    600: '#8F522E',
                    700: '#723F22',
                },
                cream: {
                    50: '#FDFBF7',
                    100: '#FAF5E8', // Fondo crema cálido
                    200: '#F3E9D2',
                    300: '#F8EFC4', // Crema vainilla de la tipografía del logo
                },
            },
            fontFamily: {
                serif: ['"Fraunces"', 'Georgia', 'serif'],
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                script: ['"Dancing Script"', 'cursive'],
            },
            boxShadow: {
                soft: '0 10px 30px -10px rgba(42, 54, 35, 0.08)',
                card: '0 4px 20px -4px rgba(42, 54, 35, 0.07)',
            },
        },
    },
    plugins: [forms],
};
