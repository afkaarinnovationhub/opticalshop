/**
 * Colour palette - the ONE place the app's colours are defined.
 * Used by the Tailwind Play CDN (partials/head.php) and by the CLI build
 * (tailwind.config.js requires this file).
 *
 * Design: black & white. "brand" and "slate" are true neutrals (no blue tint).
 * Status colours are muted, low-saturation tones so nothing glares:
 *   emerald = sage (success), red = brick (danger), amber = ochre (warning),
 *   blue = steel (info), violet = mauve (job "ready").
 * Views keep using the normal class names (bg-brand-600, text-red-600 ...).
 */
(function (root) {
  var neutral = {
    50: '#fafafa', 100: '#f4f4f4', 200: '#e6e6e6', 300: '#d2d2d2', 400: '#a3a3a3',
    500: '#737373', 600: '#525252', 700: '#3d3d3d', 800: '#262626', 900: '#171717', 950: '#0b0b0b',
  };
  var colors = {
    slate: neutral,
    gray: neutral,
    brand: {
      50: '#f6f6f6', 100: '#ececec', 200: '#dadada', 300: '#bdbdbd', 400: '#8f8f8f',
      500: '#3a3a3a', 600: '#141414', 700: '#000000', 800: '#000000', 900: '#000000',
    },
    emerald: {
      50: '#f4f7f5', 100: '#e4ece6', 200: '#c9d9cd', 300: '#a6bfad', 400: '#7f9f88',
      500: '#5f826a', 600: '#4b6a55', 700: '#3d5646', 800: '#32463a', 900: '#283830',
    },
    red: {
      50: '#faf5f4', 100: '#f2e5e3', 200: '#e5cbc7', 300: '#d3a8a2', 400: '#bc857d',
      500: '#a3655d', 600: '#8c5049', 700: '#73413c', 800: '#5c3532', 900: '#472a28',
    },
    amber: {
      50: '#faf7f1', 100: '#f1eadb', 200: '#e3d5b7', 300: '#d0bb8c', 400: '#ba9e64',
      500: '#9f8247', 600: '#836a39', 700: '#6a552f', 800: '#554428', 900: '#443722',
    },
    blue: {
      50: '#f4f6f8', 100: '#e5e9ee', 200: '#ccd4dd', 300: '#a9b6c4', 400: '#8294a8',
      500: '#64778d', 600: '#506175', 700: '#424f5f', 800: '#36404d', 900: '#2c343e',
    },
    violet: {
      50: '#f7f6f8', 100: '#ebe9ef', 200: '#d6d2df', 300: '#b9b3c8', 400: '#9890ab',
      500: '#7b728f', 600: '#645c77', 700: '#514b61', 800: '#423e4f', 900: '#353240',
    },
  };
  var theme = {
    extend: {
      colors: colors,
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'sans-serif'],
      },
      boxShadow: {
        sm: '0 1px 2px 0 rgb(0 0 0 / 0.04)',
        DEFAULT: '0 1px 3px 0 rgb(0 0 0 / 0.06), 0 1px 2px -1px rgb(0 0 0 / 0.04)',
        lg: '0 10px 30px -12px rgb(0 0 0 / 0.18)',
      },
    },
  };
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = theme;
  } else if (root.tailwind) {
    root.tailwind.config = { theme: theme };
  }
})(typeof window !== 'undefined' ? window : this);
