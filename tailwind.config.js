/** Tailwind config for the optional CLI build (see README).
 *  Colours live in public/assets/js/tailwind-theme.js (shared with the CDN fallback). */
module.exports = {
  content: ['./app/Views/**/*.php', './public/assets/js/**/*.js'],
  theme: require('./public/assets/js/tailwind-theme.js'),
  // Classes built dynamically in PHP (dashboard tile grid)
  safelist: ['xl:grid-cols-3', 'xl:grid-cols-4', 'xl:grid-cols-5', 'xl:grid-cols-6'],
  plugins: [],
};
