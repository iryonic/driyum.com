/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./*.php",
    "./includes/**/*.php",
    "./admin/**/*.php",
    "./api/**/*.php",
    "./assets/js/**/*.js"
  ],
  safelist: [
    "text-[#19DC7E]",
    "text-amber-500"
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ["Figtree", "system-ui", "-apple-system", "sans-serif"],
        heading: ["Montserrat", "Figtree", "sans-serif"],
        cute: ["Delius", "cursive"]
      },
      colors: {
        brand: {
          dark: "#004F42",
          darker: "#003a31",
          primary: "#15803d",
          accent: "#24B25D",
          soft: "#17775D",
          vibrant: "#24B25D",
          orange: "#F67E42",
          cream: "#FFFEDC",
          yellow: "#EDB02C",
          light: "#f0fdf4"
        }
      },
      boxShadow: {
        "2xs": "0 1px 0 0 rgb(0 0 0 / 0.05)",
        xs: "0 1px 2px 0 rgb(0 0 0 / 0.05)"
      }
    }
  },
  plugins: []
};
