import type { Config } from 'tailwindcss';
const config: Config = { darkMode: ['class'], content: ['./app/**/*.{ts,tsx}', './components/**/*.{ts,tsx}'], theme: { extend: { colors: { navy: '#102a43', gold: '#c9a44c', ivory: '#f8f5ef', ink: '#1f2933', 'ybc-burgundy': '#58152D', 'ybc-secondary': '#350D20', 'ybc-gold': '#C99A45', 'ybc-ivory': '#FAF7F2' }, fontFamily: { sans: ['var(--font-inter)', 'sans-serif'], serif: ['Georgia', 'serif'] } } }, plugins: [] };
export default config;
