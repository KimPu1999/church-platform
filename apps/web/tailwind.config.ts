import type { Config } from 'tailwindcss';
const config: Config = { darkMode: ['class'], content: ['./app/**/*.{ts,tsx}', './components/**/*.{ts,tsx}'], theme: { extend: { colors: { navy: '#102a43', 'secondary-navy': '#243b53', gold: '#c9a44c', ivory: '#f8f5ef', ink: '#1f2933' }, fontFamily: { sans: ['var(--font-inter)', 'sans-serif'], serif: ['Georgia', 'serif'] } } }, plugins: [] };
export default config;
