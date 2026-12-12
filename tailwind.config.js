import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * VENDIGO design tokens (single dark theme).
 * Direction: near-black canvas, one electric lime accent, heavy italic display type,
 * deep-teal table headers, semantic colours kept separate from the accent.
 * Use the semantic names (bg-surface, text-muted, bg-brand ...) — never raw hex in views.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                canvas: '#0a0b0a',         // page background
                surface: {
                    DEFAULT: '#111413',    // cards, sidebar
                    2: '#181c1a',          // inputs, hovered rows, raised
                    3: '#1f2421',          // pressed / selected
                },
                line: {
                    DEFAULT: '#242a27',    // borders, dividers
                    strong: '#323a36',
                },
                fg: '#f1f4ef',             // primary text
                muted: '#8b948e',          // secondary text
                subtle: '#5f6863',         // tertiary / placeholders
                brand: {
                    DEFAULT: '#b8f400',    // THE accent (buttons, active nav, key numbers)
                    soft: '#d2ff55',
                    deep: '#8cbd00',
                    ink: '#0c1000',        // text on top of brand
                },
                head: '#0f5a55',           // table header teal
                // semantic status colours (not the accent)
                ok: '#3ddc97',
                warn: '#ffb347',
                bad: '#ff6b6b',
                info: '#55b3ff',
                iris: '#8f94ff',
                orchid: '#c88cff',
                idle: '#8a948e',
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Archivo', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                '4xl': '2rem',
            },
            boxShadow: {
                glow: '0 0 0 1px rgb(184 244 0 / 0.35), 0 8px 28px -8px rgb(184 244 0 / 0.45)',
                card: '0 1px 0 0 rgb(255 255 255 / 0.03) inset, 0 12px 32px -16px rgb(0 0 0 / 0.8)',
            },
            keyframes: {
                'toast-in': {
                    '0%': { opacity: '0', transform: 'translateY(-8px) scale(.98)' },
                    '100%': { opacity: '1', transform: 'translateY(0) scale(1)' },
                },
                pulseDot: {
                    '0%, 100%': { opacity: '1', transform: 'scale(1)' },
                    '50%': { opacity: '.45', transform: 'scale(.8)' },
                },
            },
            animation: {
                'toast-in': 'toast-in .25s ease-out both',
                'pulse-dot': 'pulseDot 1.6s ease-in-out infinite',
            },
        },
    },

    plugins: [forms],
};
