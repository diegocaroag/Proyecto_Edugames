<?php

use App\Models\ActividadEvaluativa;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;
    public string $busqueda = '';
    public string $tipoFiltro = '';

    // Estado del reproductor de actividad
    public ?int $actividadActivaId = null;
    public array $actividadActivaMeta = [];
    public array $preguntasJuego = [];
    public int $indicePregunta = 0;
    public ?int $opcionSeleccionada = null;
    public ?string $estadoRespuesta = null; // null | 'correcta' | 'incorrecta'
    public int $puntosSesion = 0;
    public int $aciertosSesion = 0;
    public bool $juegoCompletado = false;
    public bool $usandoMuestra = false;

    public function seleccionarActividad(int $codigo): void
    {
        $actividad = ActividadEvaluativa::where('codigo_actividad', $codigo)->first();

        if (! $actividad) {
            return;
        }

        $asignaturaNombre = 'General';
        if (Schema::hasTable('asignatura') && $actividad->codigo_asignatura !== null) {
            $pkAsig = Schema::hasColumn('asignatura', 'codigo_asignatura') ? 'codigo_asignatura' : 'id';
            $filaAsig = DB::table('asignatura')->where($pkAsig, $actividad->codigo_asignatura)->first();
            if ($filaAsig) {
                $asignaturaNombre = (string) ($filaAsig->nombre_asignatura ?? $filaAsig->nombre ?? 'General');
            }
        }

        $this->actividadActivaId = $codigo;
        $this->actividadActivaMeta = [
            'codigo' => $codigo,
            'titulo' => (string) $actividad->nombre_actividad,
            'tipo' => (string) $actividad->tipo_actividad,
            'asignatura' => $asignaturaNombre,
        ];

        $this->cargarPreguntasDeActividad($codigo, $asignaturaNombre, (string) $actividad->nombre_actividad);

        $this->indicePregunta = 0;
        $this->opcionSeleccionada = null;
        $this->estadoRespuesta = null;
        $this->puntosSesion = 0;
        $this->aciertosSesion = 0;
        $this->juegoCompletado = false;
    }

    public function cerrarJuego(): void
    {
        $this->actividadActivaId = null;
        $this->actividadActivaMeta = [];
        $this->preguntasJuego = [];
        $this->indicePregunta = 0;
        $this->opcionSeleccionada = null;
        $this->estadoRespuesta = null;
        $this->puntosSesion = 0;
        $this->aciertosSesion = 0;
        $this->juegoCompletado = false;
        $this->usandoMuestra = false;
    }

    public function elegirOpcion(int $indiceOpcion): void
    {
        if ($this->juegoCompletado || $this->estadoRespuesta === 'correcta') {
            return;
        }

        $preguntaActual = $this->preguntasJuego[$this->indicePregunta] ?? null;
        if (! $preguntaActual || ! isset($preguntaActual['opciones'][$indiceOpcion])) {
            return;
        }

        $this->opcionSeleccionada = $indiceOpcion;
        $esCorrecta = (bool) ($preguntaActual['opciones'][$indiceOpcion]['es_correcta'] ?? false);

        if ($esCorrecta) {
            $this->estadoRespuesta = 'correcta';
            $this->puntosSesion += 10;
            $this->aciertosSesion++;
        } else {
            $this->estadoRespuesta = 'incorrecta';
        }
    }

    public function reintentarPregunta(): void
    {
        $this->opcionSeleccionada = null;
        $this->estadoRespuesta = null;
    }

    public function siguientePregunta(): void
    {
        if ($this->indicePregunta + 1 < count($this->preguntasJuego)) {
            $this->indicePregunta++;
            $this->opcionSeleccionada = null;
            $this->estadoRespuesta = null;

            return;
        }

        $this->juegoCompletado = true;
    }

    private function cargarPreguntasDeActividad(int $codigoActividad, string $asignatura, string $titulo): void
    {
        $preguntasCargadas = [];

        if (Schema::hasTable('pregunta') && Schema::hasTable('opcion_respuesta')) {
            $pkPreg = Schema::hasColumn('pregunta', 'codigo_pregunta')
                ? 'codigo_pregunta'
                : (Schema::hasColumn('pregunta', 'id_pregunta') ? 'id_pregunta' : 'id');

            $idsPreguntas = collect();

            // 1. Buscar relación en tabla pivote `preguntas_actividades`
            if (Schema::hasTable('preguntas_actividades')) {
                $colActPiv = collect(['codigo_actividad', 'id_actividad', 'actividad_evaluativa_id'])
                    ->first(fn ($c) => Schema::hasColumn('preguntas_actividades', $c));
                $colPregPiv = collect(['codigo_pregunta', 'id_pregunta', 'pregunta_id'])
                    ->first(fn ($c) => Schema::hasColumn('preguntas_actividades', $c));

                if ($colActPiv && $colPregPiv) {
                    $idsPreguntas = DB::table('preguntas_actividades')
                        ->where($colActPiv, $codigoActividad)
                        ->pluck($colPregPiv);
                }
            }

            // 2. O columna directa en `pregunta`
            if ($idsPreguntas->isEmpty()) {
                $colActDirecta = collect(['codigo_actividad', 'id_actividad', 'actividad_evaluativa_id'])
                    ->first(fn ($c) => Schema::hasColumn('pregunta', $c));

                if ($colActDirecta) {
                    $idsPreguntas = DB::table('pregunta')
                        ->where($colActDirecta, $codigoActividad)
                        ->pluck($pkPreg);
                }
            }

            if ($idsPreguntas->isNotEmpty()) {
                $filasPreguntas = DB::table('pregunta')
                    ->whereIn($pkPreg, $idsPreguntas)
                    ->get();

                $fkPregOpc = collect(['codigo_pregunta', 'id_pregunta', 'pregunta_id'])
                    ->first(fn ($c) => Schema::hasColumn('opcion_respuesta', $c));

                foreach ($filasPreguntas as $p) {
                    $idP = $p->{$pkPreg};
                    $opcionesDb = $fkPregOpc
                        ? DB::table('opcion_respuesta')->where($fkPregOpc, $idP)->get()
                        : collect();

                    if ($opcionesDb->isNotEmpty()) {
                        $opcionesFormateadas = [];
                        foreach ($opcionesDb as $op) {
                            $textoOp = (string) ($op->texto_opcion ?? $op->opcion ?? $op->respuesta ?? $op->descripcion ?? 'Opción');
                            $correctaRaw = $op->es_correcta ?? $op->correcta ?? $op->valida ?? 0;
                            $esCorrecta = in_array($correctaRaw, [1, '1', true, 'true', 'si', 'SI', 'S'], true);

                            $opcionesFormateadas[] = [
                                'texto' => $textoOp,
                                'es_correcta' => $esCorrecta,
                            ];
                        }

                        // Asegurar que al menos una opción quede marcada como correcta
                        if (! collect($opcionesFormateadas)->contains('es_correcta', true)) {
                            $opcionesFormateadas[0]['es_correcta'] = true;
                        }

                        $preguntasCargadas[] = [
                            'categoria' => $asignatura,
                            'enunciado' => (string) ($p->enunciado ?? $p->texto_pregunta ?? $p->pregunta ?? 'Responde la siguiente pregunta:'),
                            'pista' => (string) ($p->pista ?? $p->ayuda ?? 'Lee con calma cada opción antes de elegir.'),
                            'explicacion_ok' => '¡Excelente! Seleccionaste la respuesta correcta.',
                            'explicacion_error' => 'Revisa bien el enunciado y vuelve a intentarlo.',
                            'opciones' => $opcionesFormateadas,
                        ];
                    }
                }
            }
        }

        if (! empty($preguntasCargadas)) {
            $this->usandoMuestra = false;
            $this->preguntasJuego = $preguntasCargadas;

            return;
        }

        // Respaldo jugable si la actividad creada aún no tiene preguntas en BD
        $this->usandoMuestra = true;
        $this->preguntasJuego = $this->obtenerPreguntasMuestra($asignatura, $titulo);
    }

    private function obtenerPreguntasMuestra(string $asignatura, string $titulo): array
    {
        $texto = mb_strtolower($asignatura . ' ' . $titulo);

        if (str_contains($texto, 'matem') || str_contains($texto, 'triáng') || str_contains($texto, 'triang') || str_contains($texto, 'geometr')) {
            return [
                [
                    'categoria' => 'Reto matemático',
                    'enunciado' => '¿Cuánto es 7 × 8?',
                    'pista' => 'Puedes sumar 7 ocho veces o recordar 7 × 7 = 49 y sumar 7.',
                    'explicacion_ok' => '7 × 8 = 56. ¡Muy buen cálculo!',
                    'explicacion_error' => 'Ese resultado no corresponde a 7 × 8. ¡Inténtalo de nuevo!',
                    'opciones' => [
                        ['texto' => '48', 'es_correcta' => false],
                        ['texto' => '56', 'es_correcta' => true],
                        ['texto' => '64', 'es_correcta' => false],
                        ['texto' => '54', 'es_correcta' => false],
                    ],
                ],
                [
                    'categoria' => 'Geometría básica',
                    'enunciado' => '¿Cuántos lados tiene un triángulo?',
                    'pista' => 'Fíjate en la palabra "tri", que significa tres.',
                    'explicacion_ok' => 'Un triángulo tiene exactamente 3 lados y 3 vértices.',
                    'explicacion_error' => 'Recuerda que el prefijo "tri" indica tres.',
                    'opciones' => [
                        ['texto' => '4 lados', 'es_correcta' => false],
                        ['texto' => '5 lados', 'es_correcta' => false],
                        ['texto' => '3 lados', 'es_correcta' => true],
                        ['texto' => '6 lados', 'es_correcta' => false],
                    ],
                ],
                [
                    'categoria' => 'Cálculo mental',
                    'enunciado' => 'Si tienes 25 estrellas y ganas 15 más, ¿cuántas tienes en total?',
                    'pista' => 'Suma primero las decenas (20 + 10) y luego las unidades (5 + 5).',
                    'explicacion_ok' => '25 + 15 = 40 estrellas en total.',
                    'explicacion_error' => 'Vuelve a sumar 25 + 15 paso a paso.',
                    'opciones' => [
                        ['texto' => '35', 'es_correcta' => false],
                        ['texto' => '45', 'es_correcta' => false],
                        ['texto' => '40', 'es_correcta' => true],
                        ['texto' => '30', 'es_correcta' => false],
                    ],
                ],
            ];
        }

        if (str_contains($texto, 'social') || str_contains($texto, 'region') || str_contains($texto, 'geograf') || str_contains($texto, 'colombia')) {
            return [
                [
                    'categoria' => 'Geografía y mapas',
                    'enunciado' => '¿Qué parte del mapa explica el significado de sus símbolos y colores?',
                    'pista' => 'Busca el cuadro que traduce cada dibujo del mapa.',
                    'explicacion_ok' => 'La leyenda explica qué significa cada símbolo en el mapa.',
                    'explicacion_error' => 'La rosa de los vientos indica los puntos cardinales, pero los símbolos los explica la leyenda.',
                    'opciones' => [
                        ['texto' => 'La brújula', 'es_correcta' => false],
                        ['texto' => 'La leyenda', 'es_correcta' => true],
                        ['texto' => 'La escala', 'es_correcta' => false],
                        ['texto' => 'El título', 'es_correcta' => false],
                    ],
                ],
                [
                    'categoria' => 'Regiones de Colombia',
                    'enunciado' => '¿Cuál de estas es una región natural de Colombia?',
                    'pista' => 'Piensa en la región donde está la cordillera de los Andes.',
                    'explicacion_ok' => 'La región Andina es una de las regiones naturales de Colombia.',
                    'explicacion_error' => 'Revisa las regiones naturales de Colombia: Andina, Caribe, Pacífica, Orinoquía, Amazonía e Insular.',
                    'opciones' => [
                        ['texto' => 'Región Andina', 'es_correcta' => true],
                        ['texto' => 'Región Patagónica', 'es_correcta' => false],
                        ['texto' => 'Región Alpina', 'es_correcta' => false],
                        ['texto' => 'Región Ibérica', 'es_correcta' => false],
                    ],
                ],
            ];
        }

        return [
            [
                'categoria' => 'Encuentra el sinónimo',
                'enunciado' => '¿Qué palabra significa lo mismo que feliz?',
                'pista' => 'Piensa en cómo te sientes cuando celebras algo bonito.',
                'explicacion_ok' => 'Feliz y alegre expresan alegría. Son sinónimos: dos palabras que significan lo mismo.',
                'explicacion_error' => 'Esa palabra no significa lo mismo que feliz. ¡Prueba con otra!',
                'opciones' => [
                    ['texto' => 'Triste', 'es_correcta' => false],
                    ['texto' => 'Alegre', 'es_correcta' => true],
                    ['texto' => 'Lento', 'es_correcta' => false],
                    ['texto' => 'Frío', 'es_correcta' => false],
                ],
            ],
            [
                'categoria' => 'Vocabulario mágico',
                'enunciado' => '¿Cuál es el antónimo (lo contrario) de grande?',
                'pista' => 'Busca una palabra que describa algo de tamaño muy reducido.',
                'explicacion_ok' => 'Pequeño es lo contrario de grande.',
                'explicacion_error' => 'Recuerda que un antónimo expresa la idea contraria.',
                'opciones' => [
                    ['texto' => 'Enorme', 'es_correcta' => false],
                    ['texto' => 'Gigante', 'es_correcta' => false],
                    ['texto' => 'Pequeño', 'es_correcta' => true],
                    ['texto' => 'Alto', 'es_correcta' => false],
                ],
            ],
        ];
    }

    public function toggleMenu(): void
    {
        $this->menuAbierto = ! $this->menuAbierto;
    }

    public function cerrarSesion(): void
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();
        $this->redirect(route('login'), navigate: true);
    }

    private function normalizarUrlImagen(string $valor): string
    {
        $limpio = trim($valor);

        if (
            str_starts_with($limpio, 'http://') ||
            str_starts_with($limpio, 'https://') ||
            str_starts_with($limpio, '/')
        ) {
            return $limpio;
        }

        if (str_starts_with($limpio, 'assets/') || str_starts_with($limpio, 'storage/')) {
            return asset($limpio);
        }

        if (file_exists(public_path('assets/img/' . $limpio))) {
            return asset('assets/img/' . $limpio);
        }

        return asset('storage/' . ltrim($limpio, '/'));
    }

    private function obtenerImagenAsignada(ActividadEvaluativa $act, array $imagenesMapa): ?string
    {
        foreach (['imagen', 'icono', 'ruta_imagen', 'foto', 'miniatura'] as $col) {
            if (isset($act->{$col}) && trim((string) $act->{$col}) !== '') {
                return $this->normalizarUrlImagen((string) $act->{$col});
            }
        }

        $cod = (int) $act->codigo_actividad;
        if (! empty($imagenesMapa[$cod]) && trim((string) $imagenesMapa[$cod]) !== '') {
            return $this->normalizarUrlImagen((string) $imagenesMapa[$cod]);
        }

        return null;
    }

    private function imagenAleatoriaSinAsignar(): string
    {
        $candidatos = ['libritoAct.png', 'cohete.png', 'edm.png', 'Trofeo.png'];
        $existentes = array_values(array_filter(
            $candidatos,
            fn ($archivo) => file_exists(public_path('assets/img/' . $archivo))
        ));

        if (! empty($existentes)) {
            return asset('assets/img/' . Arr::random($existentes));
        }

        return asset('assets/img/Trofeo.png');
    }

    public function with(): array
    {
        $usuario = Auth::user();
        $nombreMostrar = $usuario?->nombre_usuario ?: ($usuario?->name ?: 'Explorador');

        $asignaturasMapa = [];
        if (Schema::hasTable('asignatura')) {
            $pkAsig = Schema::hasColumn('asignatura', 'codigo_asignatura') ? 'codigo_asignatura' : 'id';
            foreach (DB::table('asignatura')->get() as $asig) {
                $clave = $asig->{$pkAsig} ?? null;
                if ($clave !== null) {
                    $asignaturasMapa[$clave] = (string) ($asig->nombre_asignatura ?? $asig->nombre ?? ('Asignatura #' . $clave));
                }
            }
        }

        $imagenesMapa = Cache::get('edugames_act_imagenes', []);
        if (! is_array($imagenesMapa)) {
            $imagenesMapa = [];
        }

        $query = ActividadEvaluativa::query()->orderByDesc('codigo_actividad');

        if (trim($this->busqueda) !== '') {
            $termino = '%' . trim($this->busqueda) . '%';
            $query->where(function ($q) use ($termino) {
                $q->where('nombre_actividad', 'like', $termino)
                    ->orWhere('tipo_actividad', 'like', $termino)
                    ->orWhere('codigo_asignatura', 'like', $termino);
            });
        }

        if ($this->tipoFiltro !== '') {
            $query->where('tipo_actividad', $this->tipoFiltro);
        }

        $paletas = [
            ['borde' => '#3B82F6', 'badge' => '#2563EB', 'btn' => '#2563EB', 'simbolo' => '÷'],
            ['borde' => '#8B5CF6', 'badge' => '#7C3AED', 'btn' => '#7C3AED', 'simbolo' => 'Aa'],
            ['borde' => '#10B981', 'badge' => '#10B981', 'btn' => '#10B981', 'simbolo' => '✦'],
            ['borde' => '#F97316', 'badge' => '#F97316', 'btn' => '#F97316', 'simbolo' => '⚡'],
            ['borde' => '#F43F5E', 'badge' => '#7C3AED', 'btn' => '#F43F5E', 'simbolo' => '★'],
        ];

        $actividades = $query->get()->values()->map(function ($act, $idx) use ($asignaturasMapa, $imagenesMapa, $paletas) {
            $pal = $paletas[$idx % count($paletas)];
            $cod = (int) $act->codigo_actividad;
            $codAsig = $act->codigo_asignatura;
            $tipo = (string) $act->tipo_actividad;

            $imagenAsignada = $this->obtenerImagenAsignada($act, $imagenesMapa);
            $imagenUrl = $imagenAsignada ?? $this->imagenAleatoriaSinAsignar();

            return [
                'codigo' => $cod,
                'titulo' => (string) $act->nombre_actividad,
                'tipo' => $tipo,
                'asignatura' => $asignaturasMapa[$codAsig] ?? ('Asignatura #' . $codAsig),
                'imagen_url' => $imagenUrl,
                'borde_color' => $pal['borde'],
                'badge_bg' => $pal['badge'],
                'btn_bg' => $pal['btn'],
                'simbolo' => $pal['simbolo'],
            ];
        });

        $tiposDisponibles = ActividadEvaluativa::query()
            ->select('tipo_actividad')
            ->distinct()
            ->pluck('tipo_actividad')
            ->filter()
            ->values();

        return [
            'usuario' => $usuario,
            'nombreMostrar' => $nombreMostrar,
            'actividades' => $actividades,
            'tiposDisponibles' => $tiposDisponibles,
        ];
    }
}; ?>

<div class="est-actividades-root" style="min-height:100vh;background:#EEF4FC;font-family:'Segoe UI',system-ui,-apple-system,sans-serif;" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/style-dashboardEst.css', 'resources/js/app.js'])

    <header class="navbar" style="background:#FFFFFF;padding:0.85rem 2rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;box-shadow:0 4px 16px rgba(15,23,42,0.04);">
        <a href="{{ route('estudiante.dashboard') }}" wire:navigate class="brand-link" aria-label="EduGames Kids inicio">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids" class="brand-logo" style="height:42px;width:auto;">
        </a>

        <div class="header-right" style="margin-left:auto;display:flex;align-items:center;gap:0.65rem;flex-wrap:wrap;">
            <nav class="nav-menu" aria-label="Navegación principal" style="display:flex;align-items:center;gap:0.5rem;">
                <a href="{{ route('estudiante.dashboard') }}" wire:navigate class="nav-item" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.9rem;border-radius:999px;font-weight:700;text-decoration:none;color:#334155;">
                    <img src="{{ asset('assets/img/CasaDash.png') }}" alt="Inicio" style="width:18px;height:18px;object-fit:contain;">
                    <span>Inicio</span>
                </a>

                <a href="{{ route('estudiante.actividades') }}" wire:navigate class="nav-item active" aria-current="page" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.95rem;border-radius:999px;font-weight:800;text-decoration:none;background:#EDE9FE;color:#5B21B6;border:1.5px solid #C4B5FD;">
                    <img src="{{ asset('assets/img/ActividadesDash.png') }}" alt="Actividades" style="width:18px;height:18px;object-fit:contain;">
                    <span>Actividades</span>
                </a>

                <a href="{{ route('estudiante.logros') }}" wire:navigate class="nav-item" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.9rem;border-radius:999px;font-weight:700;text-decoration:none;color:#334155;">
                    <img src="{{ asset('assets/img/Trofeo.png') }}" alt="Mis logros" style="width:18px;height:18px;object-fit:contain;">
                    <span>Mis logros</span>
                </a>
            </nav>

            <div style="position:relative;display:flex;align-items:center;gap:0.5rem;">
                <button
                    type="button"
                    wire:click="toggleMenu"
                    class="user-pill"
                    style="background:#FEF3C7;border:1.5px solid #FBBF24;border-radius:999px;padding:0.35rem 0.85rem;cursor:pointer;display:inline-flex;align-items:center;gap:0.45rem;font-weight:800;color:#1E293B;"
                >
                    <img
                        src="{{ edugames_avatar_url($usuario) }}"
                        alt="Avatar de {{ $nombreMostrar }}"
                        style="width:24px;height:24px;border-radius:999px;object-fit:cover;"
                    >
                    <span>{{ $nombreMostrar }}</span>
                </button>

                @if ($menuAbierto)
                    <div style="position:absolute;right:0;top:calc(100% + 0.45rem);min-width:190px;background:#FFFFFF;border:1.5px solid #E2E8F0;border-radius:14px;padding:0.4rem;box-shadow:0 10px 24px rgba(15,23,42,0.12);z-index:50;display:flex;flex-direction:column;gap:0.2rem;">
                        <a href="{{ route('settings.profile') }}" wire:navigate style="padding:0.55rem 0.8rem;border-radius:10px;font-weight:700;color:#0F172A;text-decoration:none;">
                            Configurar perfil
                        </a>
                        <button type="button" wire:click="cerrarSesion" style="padding:0.55rem 0.8rem;border-radius:10px;font-weight:700;color:#DC2626;background:transparent;border:none;text-align:left;cursor:pointer;">
                            Cerrar sesión
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <main style="max-width:1180px;margin:0 auto;padding:1.5rem 1.5rem 3rem;display:flex;flex-direction:column;gap:1.25rem;">
        @if ($actividadActivaId && ! empty($preguntasJuego))
            @php
                $totalPreguntas = count($preguntasJuego);
                $preguntaActual = $preguntasJuego[$indicePregunta] ?? $preguntasJuego[0];
                $porcentajeProgreso = (int) round((($indicePregunta + ($estadoRespuesta === 'correcta' ? 1 : 0)) / max(1, $totalPreguntas)) * 100);
                $letras = ['A', 'B', 'C', 'D', 'E', 'F'];
            @endphp

            <div>
                <button
                    type="button"
                    wire:click="cerrarJuego"
                    style="background:transparent;border:none;color:#1D4ED8;font-weight:800;font-size:0.9rem;cursor:pointer;display:inline-flex;align-items:center;gap:0.4rem;padding:0;"
                >
                    <span>← Volver a actividades</span>
                    <span style="color:#64748B;font-weight:600;">/ {{ $actividadActivaMeta['asignatura'] ?? 'General' }}</span>
                </button>
            </div>

            <section style="background:linear-gradient(90deg,#6D28D9 0%,#7C3AED 55%,#8B5CF6 100%);border-radius:20px;padding:1.25rem 1.65rem;color:#FFFFFF;display:flex;align-items:center;justify-content:space-between;gap:1rem;box-shadow:0 8px 20px rgba(109,40,217,0.22);">
                <div>
                    <div style="font-size:0.78rem;font-weight:800;text-transform:uppercase;letter-spacing:0.04em;opacity:0.9;">
                        {{ $actividadActivaMeta['tipo'] ?? 'Actividad' }} · {{ $actividadActivaMeta['asignatura'] ?? 'General' }}
                    </div>
                    <h1 style="margin:0.2rem 0 0;font-size:1.75rem;font-weight:900;">
                        {{ $actividadActivaMeta['titulo'] ?? 'Actividad' }}
                    </h1>
                </div>
                <img src="{{ asset('assets/img/libritoAct.png') }}" alt="Actividad" style="width:58px;height:58px;object-fit:contain;flex-shrink:0;">
            </section>

            <section style="background:#FFFFFF;border:1.5px solid #E2E8F0;border-radius:14px;padding:0.75rem 1.1rem;display:flex;align-items:center;gap:1rem;">
                <span style="font-size:0.85rem;font-weight:800;color:#1E293B;white-space:nowrap;">
                    Pregunta {{ min($indicePregunta + 1, $totalPreguntas) }} de {{ $totalPreguntas }}
                </span>
                <div style="flex:1;height:10px;background:#E2E8F0;border-radius:999px;overflow:hidden;">
                    <div style="height:100%;width:{{ $porcentajeProgreso }}%;background:#10B981;border-radius:999px;transition:width 0.25s ease;"></div>
                </div>
                <span style="font-size:0.82rem;font-weight:800;color:#475569;">
                    {{ min($indicePregunta + 1, $totalPreguntas) }}/{{ $totalPreguntas }}
                </span>
            </section>

            @if ($juegoCompletado)
                <section style="background:#FFFFFF;border:2px solid #10B981;border-radius:22px;padding:2rem;text-align:center;display:flex;flex-direction:column;align-items:center;gap:0.85rem;">
                    <img src="{{ asset('assets/img/Trofeo.png') }}" alt="Trofeo" style="width:72px;height:72px;object-fit:contain;">
                    <h2 style="margin:0;font-size:1.65rem;font-weight:900;color:#0F172A;">
                        ¡Completaste {{ $actividadActivaMeta['titulo'] ?? 'la actividad' }}!
                    </h2>
                    <p style="margin:0;font-size:0.98rem;font-weight:700;color:#475569;">
                        Acertaste {{ $aciertosSesion }} de {{ $totalPreguntas }} preguntas y sumaste {{ $puntosSesion }} puntos en esta sesión.
                    </p>
                    <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-top:0.5rem;">
                        <button
                            type="button"
                            wire:click="seleccionarActividad({{ $actividadActivaId }})"
                            style="background:#7C3AED;color:#FFFFFF;border:none;border-radius:12px;padding:0.7rem 1.25rem;font-weight:800;cursor:pointer;"
                        >
                            Volver a jugar
                        </button>
                        <button
                            type="button"
                            wire:click="cerrarJuego"
                            style="background:#1D4ED8;color:#FFFFFF;border:none;border-radius:12px;padding:0.7rem 1.25rem;font-weight:800;cursor:pointer;"
                        >
                            Elegir otra actividad
                        </button>
                    </div>
                </section>
            @else
                <section style="display:grid;grid-template-columns:minmax(0,2fr) minmax(270px,1fr);gap:1.15rem;align-items:start;">
                    <!-- TARJETA IZQUIERDA: PREGUNTA Y OPCIONES -->
                    <div style="background:#FFFFFF;border:2px solid {{ $estadoRespuesta === 'correcta' ? '#10B981' : ($estadoRespuesta === 'incorrecta' ? '#F43F5E' : '#C4B5FD') }};border-radius:22px;padding:1.35rem 1.5rem;display:flex;flex-direction:column;gap:1rem;">
                        <div>
                            <span style="display:inline-block;background:#F3E8FF;color:#6D28D9;padding:0.25rem 0.7rem;border-radius:999px;font-size:0.78rem;font-weight:800;margin-bottom:0.55rem;">
                                {{ $preguntaActual['categoria'] }}
                            </span>
                            <h2 style="margin:0;font-size:1.35rem;font-weight:900;color:#0F172A;">
                                {{ $preguntaActual['enunciado'] }}
                            </h2>
                        </div>

                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:0.75rem;">
                            @foreach ($preguntaActual['opciones'] as $idxOp => $op)
                                @php
                                    $esEsta = $opcionSeleccionada === $idxOp;
                                    $bordeOp = '#CBD5E1';
                                    $bgOp = '#FFFFFF';
                                    $badgeBg = '#F1F5F9';
                                    $badgeColor = '#1E293B';

                                    if ($esEsta && $estadoRespuesta === 'correcta') {
                                        $bordeOp = '#10B981';
                                        $bgOp = '#ECFDF5';
                                        $badgeBg = '#059669';
                                        $badgeColor = '#FFFFFF';
                                    } elseif ($esEsta && $estadoRespuesta === 'incorrecta') {
                                        $bordeOp = '#EF4444';
                                        $bgOp = '#FEF2F2';
                                        $badgeBg = '#DC2626';
                                        $badgeColor = '#FFFFFF';
                                    }
                                @endphp

                                <button
                                    type="button"
                                    wire:click="elegirOpcion({{ $idxOp }})"
                                    style="background:{{ $bgOp }};border:2px solid {{ $bordeOp }};border-radius:14px;padding:0.75rem 0.95rem;display:flex;align-items:center;justify-content:space-between;gap:0.65rem;cursor:pointer;text-align:left;"
                                >
                                    <span style="display:flex;align-items:center;gap:0.6rem;">
                                        <span style="width:28px;height:28px;border-radius:8px;background:{{ $badgeBg }};color:{{ $badgeColor }};font-weight:900;font-size:0.82rem;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                                            {{ $letras[$idxOp] ?? ($idxOp + 1) }}
                                        </span>
                                        <span style="font-weight:800;font-size:0.95rem;color:#0F172A;">
                                            {{ $op['texto'] }}
                                        </span>
                                    </span>

                                    @if ($esEsta && $estadoRespuesta === 'correcta')
                                        <span style="color:#059669;font-weight:900;">✓</span>
                                    @elseif ($esEsta && $estadoRespuesta === 'incorrecta')
                                        <span style="color:#DC2626;font-weight:900;">✕</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        @if ($estadoRespuesta === 'correcta')
                            <div style="background:#D1FAE5;border:1.5px solid #6EE7B7;border-radius:14px;padding:0.9rem 1rem;color:#065F46;">
                                <div style="font-weight:900;font-size:0.95rem;">✓ ¡Correcta!</div>
                                <div style="font-size:0.84rem;font-weight:600;margin-top:0.2rem;">
                                    {{ $preguntaActual['explicacion_ok'] }}
                                </div>
                            </div>

                            <button
                                type="button"
                                wire:click="siguientePregunta"
                                style="width:100%;background:#1D4ED8;color:#FFFFFF;border:none;border-radius:14px;padding:0.82rem 1.2rem;font-size:0.95rem;font-weight:800;cursor:pointer;"
                            >
                                {{ $indicePregunta + 1 < $totalPreguntas ? 'Siguiente pregunta →' : 'Finalizar actividad →' }}
                            </button>
                        @elseif ($estadoRespuesta === 'incorrecta')
                            <div style="background:#FEE2E2;border:1.5px solid #FCA5A5;border-radius:14px;padding:0.9rem 1rem;color:#991B1B;">
                                <div style="font-weight:900;font-size:0.95rem;">↻ Inténtalo de nuevo</div>
                                <div style="font-size:0.84rem;font-weight:600;margin-top:0.2rem;">
                                    {{ $preguntaActual['explicacion_error'] }}
                                </div>
                            </div>

                            <button
                                type="button"
                                wire:click="reintentarPregunta"
                                style="width:100%;background:#E11D48;color:#FFFFFF;border:none;border-radius:14px;padding:0.82rem 1.2rem;font-size:0.95rem;font-weight:800;cursor:pointer;"
                            >
                                Volver a intentar ↻
                            </button>
                        @else
                            <div style="background:#F8FAFC;border:1.5px dashed #CBD5E1;border-radius:14px;padding:0.85rem 1rem;font-size:0.85rem;font-weight:700;color:#475569;">
                                Elige una de las opciones de arriba para comprobar tu respuesta.
                            </div>
                        @endif
                    </div>

                    <!-- PANEL DERECHO: GUÍA, PISTA Y PUNTOS -->
                    <aside style="background:#FFFFFF;border:2px solid #C4B5FD;border-radius:22px;padding:1.25rem;display:flex;flex-direction:column;gap:0.85rem;">
                        <div style="background:#F3E8FF;border-radius:16px;padding:0.9rem;text-align:center;">
                            <img src="{{ asset('assets/img/edm.png') }}" alt="Guía" style="width:76px;height:76px;object-fit:contain;margin:0 auto;">
                        </div>

                        <div>
                            <h3 style="margin:0;font-size:1.08rem;font-weight:900;color:#0F172A;">¡Activa tu magia!</h3>
                            <p style="margin:0.3rem 0 0;font-size:0.84rem;color:#475569;line-height:1.45;">
                                Lee la pregunta con calma y elige la respuesta que creas correcta.
                            </p>
                        </div>

                        <div style="background:#FFFBEB;border:1.5px solid #FDE68A;border-radius:12px;padding:0.75rem 0.85rem;">
                            <div style="font-size:0.75rem;font-weight:900;color:#B45309;text-transform:uppercase;">Pista</div>
                            <div style="font-size:0.84rem;font-weight:700;color:#1E293B;margin-top:0.2rem;">
                                {{ $preguntaActual['pista'] }}
                            </div>
                        </div>

                        @if ($usandoMuestra)
                            <div style="background:#FEF3C7;color:#92400E;border-radius:10px;padding:0.55rem 0.75rem;font-size:0.78rem;font-weight:800;">
                                ☆ Actividad de práctica (preguntas base)
                            </div>
                        @endif

                        <div style="border-top:1px solid #E2E8F0;padding-top:0.75rem;display:flex;align-items:center;justify-content:space-between;">
                            <span style="font-size:0.84rem;font-weight:800;color:#475569;">⭐ Puntos de esta sesión</span>
                            <span style="font-size:1.05rem;font-weight:900;color:#0F172A;">{{ $puntosSesion }} pts</span>
                        </div>
                    </aside>
                </section>
            @endif
        @else
            <section style="background:linear-gradient(90deg,#4F46E5 0%,#6366F1 55%,#7C3AED 100%);border-radius:22px;padding:1.65rem 2rem;color:#FFFFFF;display:flex;align-items:center;justify-content:space-between;gap:1rem;box-shadow:0 12px 24px rgba(79,70,229,0.2);">
                <div>
                    <h1 style="margin:0;font-size:1.85rem;font-weight:900;letter-spacing:-0.02em;">Actividades educativas</h1>
                    <p style="margin:0.4rem 0 0;font-size:0.95rem;color:rgba(255,255,255,0.92);">Elige un tema y gana puntos completando cada desafío.</p>
                </div>
                @if (file_exists(public_path('assets/img/cohete.png')))
                    <img src="{{ asset('assets/img/cohete.png') }}" alt="Cohete" style="width:74px;height:74px;object-fit:contain;flex-shrink:0;">
                @endif
            </section>

            <section style="display:flex;align-items:center;gap:0.85rem;flex-wrap:wrap;">
                <div style="flex:1 1 320px;background:#FFFFFF;border:1.5px solid #E2E8F0;border-radius:14px;padding:0.65rem 1rem;display:flex;align-items:center;gap:0.6rem;box-shadow:0 4px 12px rgba(15,23,42,0.03);">
                    <span style="color:#64748B;font-size:1rem;">🔍</span>
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="busqueda"
                        placeholder="Buscar actividades..."
                        style="width:100%;border:none;outline:none;background:transparent;font-size:0.95rem;color:#0F172A;"
                    >
                </div>

                <select
                    wire:model.live="tipoFiltro"
                    aria-label="Filtrar por tipo"
                    style="background:#F3E8FF;border:1.5px solid #E9D5FF;border-radius:14px;padding:0.72rem 1.1rem;font-size:0.9rem;font-weight:800;color:#3B0764;cursor:pointer;outline:none;"
                >
                    <option value="">▽ Todas las categorías</option>
                    @foreach ($tiposDisponibles as $tipo)
                        <option value="{{ $tipo }}">{{ $tipo }}</option>
                    @endforeach
                </select>
            </section>

            <section style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1.25rem;">
                @forelse ($actividades as $act)
                    <article style="background:#FFFFFF;border:2px solid {{ $act['borde_color'] }};border-radius:20px;padding:1.25rem 1.35rem;display:flex;flex-direction:column;justify-content:space-between;gap:1rem;box-shadow:0 8px 20px rgba(15,23,42,0.04);">
                        <div>
                            <div style="display:flex;align-items:center;gap:0.65rem;margin-bottom:0.85rem;flex-wrap:wrap;">
                                <span style="width:34px;height:34px;border-radius:10px;background:{{ $act['badge_bg'] }};color:#FFFFFF;font-weight:900;font-size:0.92rem;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    {{ $act['simbolo'] }}
                                </span>
                                <span style="background:#F1F5F9;color:#1E293B;padding:0.28rem 0.7rem;border-radius:999px;font-size:0.78rem;font-weight:700;">
                                    ☆ {{ $act['tipo'] }}
                                </span>
                            </div>

                            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:0.75rem;">
                                <div>
                                    <h2 style="margin:0;font-size:1.18rem;font-weight:900;color:#0F172A;">{{ $act['titulo'] }}</h2>
                                    <p style="margin:0.3rem 0 0;font-size:0.88rem;color:#64748B;">{{ $act['asignatura'] }}</p>
                                </div>
                                <img
                                    src="{{ $act['imagen_url'] }}"
                                    alt="{{ $act['titulo'] }}"
                                    style="width:48px;height:48px;object-fit:contain;flex-shrink:0;border-radius:8px;"
                                >
                            </div>
                        </div>

                        <button
                            type="button"
                            wire:click="seleccionarActividad({{ $act['codigo'] }})"
                            style="width:100%;background:{{ $act['btn_bg'] }};color:#FFFFFF;border:none;border-radius:12px;padding:0.7rem 1rem;font-size:0.92rem;font-weight:800;cursor:pointer;"
                        >
                            Jugar ahora
                        </button>
                    </article>
                @empty
                    <div style="grid-column:1 / -1;background:#FFFFFF;border:1.5px solid #E2E8F0;border-radius:18px;padding:2rem;text-align:center;color:#64748B;font-weight:700;">
                        Aún no hay actividades creadas por los docentes.
                    </div>
                @endforelse
            </section>
        @endif
    </main>
</div>