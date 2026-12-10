/** Tailwind config for the optional CLI build (see README). */
module.exports = {
  content: ['./app/Views/**/*.php', './public/assets/js/**/*.js'],
  theme: {
    extend: {
      colors: {
        brand: { 50: '#eef6ff', 100: '#d9eaff', 500: '#2563eb', 600: '#1d4ed8', 700: '#1e40af', 900: '#172554' },
      },
    },
  },
  // Classes built dynamically in PHP (dashboard tile grid)
  safelist: ['xl:grid-cols-3', 'xl:grid-cols-4', 'xl:grid-cols-5', 'xl:grid-cols-6'],
  plugins: [],
};
