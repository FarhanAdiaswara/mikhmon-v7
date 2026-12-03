/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './*.php',
    './dashboard/**/*.php',
    './dhcp/**/*.php',
    './hotspot/**/*.php',
    './include/**/*.php',
    './process/**/*.php',
    './radius/**/*.php',
    './report/**/*.php',
    './settings/**/*.php',
    './status/**/*.php',
    './system/**/*.php',
    './traffic/**/*.php',
    './js/mikhmon-ui.js',
    './js/exp.js'
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: [
          'Inter',
          'ui-sans-serif',
          'system-ui',
          '-apple-system',
          'BlinkMacSystemFont',
          '"Segoe UI"',
          'Roboto',
          '"Helvetica Neue"',
          'Arial',
          'sans-serif'
        ],
        mono: [
          'ui-monospace',
          'SFMono-Regular',
          'Menlo',
          'Monaco',
          'Consolas',
          '"Liberation Mono"',
          '"Courier New"',
          'monospace'
        ]
      },
      colors: {
        brand: {
          50: '#eef2ff',
          100: '#e0e7ff',
          200: '#c7d2fe',
          300: '#a5b4fc',
          400: '#818cf8',
          500: '#6366f1',
          600: '#4f46e5',
          700: '#4338ca',
          800: '#3730a3',
          900: '#312e81'
        }
      },
      boxShadow: {
        soft: '0 1px 2px 0 rgba(15, 23, 42, 0.05), 0 1px 3px 0 rgba(15, 23, 42, 0.08)',
        card: '0 1px 3px 0 rgba(15, 23, 42, 0.06), 0 4px 12px -2px rgba(15, 23, 42, 0.06)',
        'card-dark': '0 1px 3px 0 rgba(0, 0, 0, 0.35), 0 6px 20px -4px rgba(0, 0, 0, 0.45)'
      }
    }
  },
  plugins: []
};
