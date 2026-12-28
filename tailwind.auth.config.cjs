module.exports = {
            content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js'],
            theme: {
                extend: {
                    colors: {
                        primary: '#3EAEB1',
                        'primary-dark': '#2d8a8d',
                        'primary-deep': '#1f6d70',
                        secondary: '#61BACA',
                        soft: '#9FD8E1',
                        'primary-light': '#e8f7f8',
                        ink: {
                            900: '#0b1f24',
                            800: '#16323a',
                            700: '#27474f',
                            600: '#425b63',
                            500: '#536970',
                            400: '#7e9096',
                            300: '#b6c1c5',
                        },
                    },
                    fontFamily: {
                        sans: ['Geist', 'Inter', 'system-ui', 'sans-serif'],
                        body: ['Geist', 'Inter', 'system-ui', 'sans-serif'],
                        display: ['"Instrument Serif"', 'ui-serif', 'Georgia', 'serif'],
                        mono: ['"Geist Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                }
            }
        };
