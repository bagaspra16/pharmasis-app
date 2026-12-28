module.exports = {
            content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js', './public/js/pharmasis-i18n.js'],
            theme: {
                extend: {
                    colors: {
                        primary: '#3EAEB1',
                        secondary: '#61BACA',
                        soft: '#9FD8E1',
                        card: '#9CD1CE',
                        'primary-dark': '#2d8a8d',
                        'primary-light': '#e8f7f8',
                        ink: {
                            900: '#0b1f24',
                            800: '#16323a',
                            700: '#27474f',
                            500: '#5c7178',
                            400: '#8b9ba0',
                            300: '#b6c1c5',
                        },
                    },
                    fontFamily: {
                        sans: ['Geist', 'Inter', 'system-ui', 'sans-serif'],
                        body: ['Geist', 'Inter', 'system-ui', 'sans-serif'],
                        display: ['"Instrument Serif"', 'ui-serif', 'Georgia', 'serif'],
                        heading: ['Geist', 'Inter', 'system-ui', 'sans-serif'],
                        brand: ['"Instrument Serif"', 'ui-serif', 'Georgia', 'serif'],
                        mono: ['"Geist Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                        mothwing: ['Mothwing', 'serif'],
                    },
                    letterSpacing: {
                        'tightish': '-0.012em',
                        'tighter-2': '-0.025em',
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.3s ease-in-out',
                        'slide-down': 'slideDown 0.2s ease-out',
                        'pulse-soft': 'pulseSoft 2s ease-in-out infinite',
                    },
                    keyframes: {
                        fadeIn: { '0%': { opacity: 0, transform: 'translateY(4px)' }, '100%': { opacity: 1, transform: 'translateY(0)' } },
                        slideDown: { '0%': { opacity: 0, transform: 'translateY(-8px)' }, '100%': { opacity: 1, transform: 'translateY(0)' } },
                        pulseSoft: { '0%,100%': { opacity: 1 }, '50%': { opacity: 0.6 } },
                    }
                }
            }
        };
