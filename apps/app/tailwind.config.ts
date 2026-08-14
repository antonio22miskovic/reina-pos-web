/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './components/**/*.{vue,js,ts}',
    './layouts/**/*.vue',
    './pages/**/*.vue',
    './plugins/**/*.{js,ts}',
    './app.vue',
    './error.vue',
  ],
  theme: {
    extend: {
      colors: {
        // Marca Reina — Navy profundo + Oro del logo (#C59B3C exacto).
        'reina-primary': {
          DEFAULT: '#0E1B3A',
          50:  '#E8EBF3',
          100: '#C7CFE0',
          200: '#9FAFCC',
          300: '#778FB8',
          400: '#4F6FA4',
          500: '#1A2B5C',
          600: '#142247',
          700: '#0E1B3A',
          800: '#0A1429',
          900: '#060B1F',
          950: '#02040C',
        },
        'reina-accent': {
          DEFAULT: '#C59B3C',
          50:  '#FBF6E9',
          100: '#F5D58A',
          200: '#EFCB6B',
          300: '#E8C25C',
          400: '#E0B85C',
          500: '#C59B3C',
          600: '#A8842F',
          700: '#8B6D26',
          800: '#6E561E',
          900: '#503E15',
          950: '#33270D',
        },
        'surface': {
          DEFAULT: '#F8F8F5',
          50:  '#FDFDFB',
          100: '#F8F8F5',
          200: '#EFEFEC',
          300: '#E3E3DE',
          400: '#C7C7C0',
          500: '#A8A89F',
          600: '#88887E',
          700: '#686860',
          800: '#484840',
          900: '#282820',
        },
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', 'sans-serif'],
        display: ['"Cormorant Garamond"', 'Georgia', '"Times New Roman"', 'serif'],
      },
      backgroundImage: {
        'reina-gradient': 'linear-gradient(135deg, #0E1B3A 0%, #1A2B5C 50%, #C59B3C 100%)',
        'reina-gradient-soft': 'linear-gradient(180deg, #FBF6E9 0%, #F8F8F5 100%)',
      },
      boxShadow: {
        'reina-glow': '0 0 60px -10px rgba(197, 155, 60, 0.45)',
        'reina-glow-strong': '0 0 80px -10px rgba(197, 155, 60, 0.7)',
        'reina-card': '0 10px 40px -15px rgba(14, 27, 58, 0.18)',
      },
    },
  },
  plugins: [],
}