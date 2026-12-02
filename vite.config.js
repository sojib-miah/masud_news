import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";
import vue from "@vitejs/plugin-vue";

export default defineConfig({
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.js"],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss(),
    ],
    server: {
        host: "127.0.0.1",
        port: 5173,
        strictPort: true, // fail if 5173 is taken, instead of moving to 5174
        hmr: {
            host: "127.0.0.1",
            port: 5173,
            protocol: "ws",
        },
        cors: true, // allow any origin during dev
        origin: "http://127.0.0.1:5173", // explicit origin so asset URLs are absolute
        proxy: {
            "/broadcasting/auth": {
                target: "http://127.0.0.1:8000",
                changeOrigin: true,
                ws: false,
            },
        },
    },
});
