const path = require("path");

/** Thư mục public_html */
const root = path.join(__dirname, "..", "..", "..", "..");

/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    path.join(root, "templates", "**", "*.{tpl.html,html}"),
    path.join(root, "modules", "**", "*.{php,tpl.html,html}"),
  ],
  /* Không inject preflight — tránh phá clinic-main / clinic-admin */
  corePlugins: {
    preflight: false,
  },
  theme: {
    extend: {},
  },
  plugins: [],
};
