import {
    defineConfig
} from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/style-index.css',
                'resources/css/style-login.css',
                'resources/css/style-registro.css',
                'resources/css/style-dashboardEst.css',
                'resources/css/style-crud.css',
                'resources/css/dashboard-docente.css',
                'resources/css/actividades-docente.css',
                'resources/css/estudiantes-docente.css',
                'resources/css/perfil-usuario.css',
                'resources/css/dashboard-admin.css',
                'resources/css/logros-estudiante.css',
                'resources/css/style-acudiente.css',

            ],
            refresh: [`resources/views/**/*`],
        }),
        tailwindcss(),
    ],
    server: {
        cors: true,
    },
});