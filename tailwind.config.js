/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: "class",
  content: [
    "./views/**/*.php",
    "./public/assets/**/*.js",
    "./src/**/*.php"
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          DEFAULT: "#0B3B5C",
          hover: "#0F5A8A",
          soft: "#EAF2F7"
        },
        accent: {
          DEFAULT: "#F2A93B",
          hover: "#DC9224",
          soft: "#FEF6E7"
        },
        canvas: "#F7F8FA",
        surface: "#FFFFFF",
        border: "#E3E7EE",
        ink: {
          DEFAULT: "#14213D",
          secondary: "#5B6578"
        },
        status: {
          success: "#16A34A",
          warning: "#D97706",
          danger: "#DC2626",
          info: "#2563EB"
        }
      },
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'sans-serif']
      },
      maxWidth: {
        container: "1200px"
      },
      borderRadius: {
        card: "12px",
        input: "8px"
      },
      boxShadow: {
        card: "0 1px 3px rgba(20, 33, 61, 0.05), 0 1px 2px rgba(20, 33, 61, 0.03)",
        "card-hover": "0 8px 20px rgba(20, 33, 61, 0.07), 0 2px 6px rgba(20, 33, 61, 0.04)",
        modal: "0 20px 45px rgba(20, 33, 61, 0.16)"
      },
      transitionDuration: {
        150: "150ms",
        180: "180ms",
        200: "200ms"
      }
    }
  },
  plugins: []
};
