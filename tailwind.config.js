import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                pine: {
                    DEFAULT: '#102F15',
                    hover: '#194320',
                    soft: '#EBF2EC',
                },
                sand: {
                    DEFAULT: '#D8CBB7',
                    soft: '#F4F1EA',
                },
                slate: {
                    850: '#151f32',
                },
            },
        },
    },

    plugins: [],
};
