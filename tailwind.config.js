/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './*.php',
    './*.html',
    './manager/*.php',
    './includes/*.php',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Segoe UI', 'Trebuchet MS', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
