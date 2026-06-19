import type { Config } from "tailwindcss";

const config: Config = {
  content: ["./app/**/*.{js,ts,jsx,tsx}", "./components/**/*.{js,ts,jsx,tsx}"],
  theme: {
    extend: {
      colors: {
        ink: "#17201B",
        mint: "#2FBF71",
        coral: "#F26B5E",
        cloud: "#F5F7F6",
      },
    },
  },
  plugins: [],
};

export default config;
