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
          DEFAULT: '#0E1B3A', // deep navy — base de marca
          50:  '#E8EBF3',
          100: '#C7CFE0',
          200: '#9FAFCC',
          300: '#778FB8',
          400: '#4F6FA4',
          500: '#1A2B5C', // navy medio — hover/active
          600: '#142247',
          700: '#0E1B3A', // base
          800: '#0A1429',
          900: '#060B1F', // casi negro navy
          950: '#02040C',
        },
        'reina-accent': {
          DEFAULT: '#C59B3C', // oro del logo — EXACTO
          50:  '#FBF6E9',
          100: '#F5D58A', // oro muy claro — fondos suaves
          200: '#EFCB6B',
          300: '#E8C25C',
          400: '#E0B85C', // oro claro — hover
          500: '#C59B3C', // base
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
        // Gradiente principal: navy → navy → oro (premium).
        'reina-gradient': 'linear-gradient(135deg, #0E1B3A 0%, #1A2B5C 50%, #C59B3C 100%)',
        // Gradiente suave de fondo para hero: cream → blanco cálido.
        'reina-gradient-soft': 'linear-gradient(180deg, #FBF6E9 0%, #F8F8F5 100%)',
        // Mesh: navy muy sutil + oro muy sutil en esquinas.
        'reina-mesh': 'radial-gradient(at 0% 0%, rgba(14, 27, 58, 0.04) 0%, transparent 50%), radial-gradient(at 100% 100%, rgba(197, 155, 60, 0.08) 0%, transparent 50%)',
      },
      boxShadow: {
        'reina-glow': '0 0 60px -10px rgba(197, 155, 60, 0.45)',
        'reina-card': '0 10px 40px -15px rgba(14, 27, 58, 0.18)',
        'reina-glow-strong': '0 0 80px -10px rgba(197, 155, 60, 0.7)',
      },
      animation: {
        'fade-up': 'fadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards',
        'fade-in': 'fadeIn 0.6s ease-out forwards',
        'pulse-soft': 'pulseSoft 3s ease-in-out infinite',
      },
      keyframes: {
        fadeUp: {
          '0%':   { opacity: '0', transform: 'translateY(24px)' },
          '100%': { opacity: '1', transform: 'translateY(0)' },
        },
        fadeIn: {
          '0%':   { opacity: '0' },
          '100%': { opacity: '1' },
        },
        pulseSoft: {
          '0%, 100%': { opacity: '1' },
          '50%':      { opacity: '0.7' },
        },
      },
    },
  },
  plugins: [],
}