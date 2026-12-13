<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;
    public string $seccionActiva = 'inicio'; // 'inicio' | 'logros'
    public ?string $misionSeleccionada = null;

    public function irSeccion(string $seccion, ?string $mision = null): void
    {
        if ($seccion === 'logros') {
            $this->redirect(route('estudiante.logros'), navigate: true);

            return;
        }

        $this->seccionActiva = in_array($seccion, ['inicio', 'logros'], true)
            ? $seccion
            : 'inicio';
        $this->misionSeleccionada = $mision;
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

    private function resolverIdEstudiante($user): ?int
    {
        if (! $user) {
            return null;
        }

        if ($user->estudiante?->id_estudiante) {
            return (int) $user->estudiante->id_estudiante;
        }

        if ($user->estudiante?->id) {
            return (int) $user->estudiante->id;
        }

        if (Schema::hasTable('estudiante')) {
            $idUsuario = (int) ($user->id_usuario ?? $user->id ?? 0);
            $colUser = collect(['id_usuario', 'usuario_id', 'user_id'])
                ->first(fn ($c) => Schema::hasColumn('estudiante', $c));

            if ($idUsuario > 0 && $colUser) {
                $fila = DB::table('estudiante')->where($colUser, $idUsuario)->first();
                if ($fila) {
                    return (int) ($fila->id_estudiante ?? $fila->id ?? 0) ?: null;
                }
            }
        }

        return null;
    }

    private function construirResumenDashboard($user): array
    {
        $idEstudiante = $this->resolverIdEstudiante($user);
        $puntosTotales = 0;
        $porcentajeAventura = 0;
        $insigniasObtenidas = 0;

        if ($idEstudiante) {
            if (Schema::hasTable('historial_pun')) {
                $colEstHist = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('historial_pun', $c));

                if ($colEstHist) {
                    $filasHist = DB::table('historial_pun')
                        ->where($colEstHist, $idEstudiante)
                        ->get();

                    if ($filasHist->isNotEmpty()) {
                        $acumulado = 0;
                        foreach ($filasHist as $h) {
                            $delta = (int) ($h->puntos ?? $h->puntaje ?? $h->cambio ?? $h->valor ?? 0);
                            $acumulado = isset($h->puntaje_total) || isset($h->total_puntos)
                                ? (int) ($h->puntaje_total ?? $h->total_puntos)
                                : ($acumulado + $delta);
                        }
                        $puntosTotales = max(0, $acumulado);
                    }
                }
            }

            $promedioCalificaciones = null;
            if (Schema::hasTable('calificacion')) {
                $colEstCal = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('calificacion', $c));

                if ($colEstCal) {
                    $filasCal = DB::table('calificacion')->where($colEstCal, $idEstudiante)->get();
                    if ($filasCal->isNotEmpty()) {
                        $porcentajes = collect();
                        $sumaPts = 0;

                        foreach ($filasCal as $f) {
                            $pts = (int) ($f->puntaje ?? $f->puntos ?? $f->calificacion ?? $f->nota ?? 0);
                            $sumaPts += $pts;
                            $aciertos = (int) ($f->aciertos ?? $f->correctas ?? 0);
                            $totalPreg = max(0, (int) ($f->total_preguntas ?? $f->total ?? 0));
                            $pct = isset($f->porcentaje)
                                ? (int) $f->porcentaje
                                : ($totalPreg > 0 ? (int) round(($aciertos / $totalPreg) * 100) : min(100, max(0, $pts)));
                            $porcentajes->push(min(100, max(0, $pct)));
                        }

                        if ($puntosTotales === 0) {
                            $puntosTotales = max(0, $sumaPts);
                        }

                        if ($porcentajes->isNotEmpty()) {
                            $promedioCalificaciones = min(100, max(0, (int) round($porcentajes->avg())));
                        }
                    }
                }
            }

            if (Schema::hasTable('progreso')) {
                $colEstProg = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('progreso', $c));
                if ($colEstProg) {
                    $prog = DB::table('progreso')->where($colEstProg, $idEstudiante)->first();
                    if ($prog && isset($prog->porcentaje)) {
                        $porcentajeAventura = min(100, max(0, (int) $prog->porcentaje));
                    } elseif ($promedioCalificaciones !== null) {
                        $porcentajeAventura = $promedioCalificaciones;
                    }
                }
            } elseif ($promedioCalificaciones !== null) {
                $porcentajeAventura = $promedioCalificaciones;
            }

            if (Schema::hasTable('estudiante_insignia')) {
                $colEstIns = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('estudiante_insignia', $c));
                if ($colEstIns) {
                    $insigniasObtenidas = DB::table('estudiante_insignia')
                        ->where($colEstIns, $idEstudiante)
                        ->count();
                }
            }
        }

        $metaNivel = 300;
        $nivel = $puntosTotales > 0 ? max(1, intdiv($puntosTotales, 60) + 1) : 1;
        $puntosEnNivel = $puntosTotales % $metaNivel;
        $puntosParaSiguiente = $puntosEnNivel === 0 && $puntosTotales > 0
            ? 0
            : ($metaNivel - $puntosEnNivel);
        $progresoPuntosPorcentaje = min(100, (int) round(($puntosEnNivel / $metaNivel) * 100));

        return [
            'porcentajeAventura' => $porcentajeAventura,
            'nivel' => $nivel,
            'tituloNivel' => $puntosTotales > 0 ? 'Explorador en marcha' : 'Inicio de aventura',
            'puntosTotales' => $puntosTotales,
            'puntosParaSiguiente' => $puntosParaSiguiente,
            'progresoPuntosPorcentaje' => $progresoPuntosPorcentaje,
            'insigniasObtenidas' => $insigniasObtenidas,
        ];
    }

    public function with(): array
    {
        $usuario = Auth::user();
        $nombreMostrar = $usuario?->nombre_usuario ?: ($usuario?->name ?: 'Explorador');

        return array_merge(
            [
                'usuario' => $usuario,
                'nombreMostrar' => $nombreMostrar,
            ],
            $this->construirResumenDashboard($usuario)
        );
    }
}; ?>

<div class="dashboard-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/style-dashboardEst.css', 'resources/js/app.js'])

    <!-- BARRA DE NAVEGACIÓN SUPERIOR -->
    <header class="navbar">
        <a href="{{ route('estudiante.dashboard') }}" wire:navigate class="brand-link" aria-label="EduGames Kids inicio">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids" class="brand-logo">
        </a>

        <div class="header-right" style="margin-left:auto;display:flex;align-items:center;gap:0.75rem;">
            <nav class="nav-menu" aria-label="Navegación principal">
                <a
                    href="{{ route('estudiante.dashboard') }}"
                    wire:navigate
                    class="nav-item active"
                    style="text-decoration:none;display:inline-flex;align-items:center;"
                >
                    <img src="{{ asset('assets/img/CasaDash.png') }}" alt="Inicio" style="width:18px;height:18px;object-fit:contain;vertical-align:middle;margin-right:4px;">
                    <span>Inicio</span>
                </a>

                <a
                    href="{{ route('estudiante.actividades') }}"
                    wire:navigate
                    class="nav-item"
                    style="text-decoration:none;display:inline-flex;align-items:center;"
                >
                    <img src="{{ asset('assets/img/ActividadesDash.png') }}" alt="Actividades" style="width:18px;height:18px;object-fit:contain;vertical-align:middle;margin-right:4px;">
                    <span>Actividades</span>
                </a>

                <a
                    href="{{ route('estudiante.logros') }}"
                    wire:navigate
                    class="nav-item"
                    style="text-decoration:none;display:inline-flex;align-items:center;"
                >
                    <img src="{{ asset('assets/img/Trofeo.png') }}" alt="Mis logros" style="width:18px;height:18px;object-fit:contain;vertical-align:middle;margin-right:4px;">
                    <span>Mis logros</span>
                </a>
            </nav>

            <div style="position:relative;">
                <button
                    type="button"
                    wire:click="toggleMenu"
                    class="user-pill"
                    style="border:none;cursor:pointer;display:inline-flex;align-items:center;gap:0.5rem;"
                >
                    <img
                        src="{{ edugames_avatar_url($usuario) }}"
                        alt="Avatar de {{ $nombreMostrar }}"
                        style="width:28px;height:28px;border-radius:999px;object-fit:cover;"
                    >
                    <span class="user-pill-name">{{ $nombreMostrar }}</span>
                    <span>▾</span>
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

    <!-- CONTENIDO PRINCIPAL DEL DASHBOARD -->
    <main class="dash-wrapper">
        <!-- SECCIÓN SUPERIOR: BANNER NARANJA + PROGRESO Y PUNTOS -->
        <section class="top-section">
            <article class="welcome-banner">
                <img src="{{ asset('assets/img/Trofeo.png') }}" alt="Trofeo EduGames Kids" class="trophy-img">
                <h1 class="welcome-title">¡Hola, {{ $nombreMostrar }}!</h1>
                <p class="welcome-subtitle">¡Vas genial! Sigue aprendiendo para desbloquear nuevas recompensas.</p>
                <div class="role-chip">
                    <span>☆</span>
                    <span>{{ $tituloNivel }}</span>
                </div>
            </article>

            <div class="right-stats">
                <article class="adventure-card">
                    <div class="adventure-top">
                        <h2>Tu aventura de hoy</h2>
                        <span class="percent-badge">✓ {{ $porcentajeAventura }}%</span>
                    </div>
                    <p class="level-text">Nivel {{ $nivel }} · {{ $tituloNivel }}</p>
                    <div class="progress-track">
                        <div class="progress-fill-green" style="width: {{ $porcentajeAventura }}%;"></div>
                    </div>
                    <a href="{{ route('estudiante.actividades') }}" wire:navigate class="btn-continue" style="display:inline-block;text-align:center;text-decoration:none;">
                        Continuar
                    </a>
                    <p class="adventure-note">Sigue avanzando para desbloquear más misiones.</p>
                </article>

                <article class="points-card">
                    <div class="points-top">
                        <span class="points-star">⭐</span>
                        <span class="points-value">{{ $puntosTotales }} puntos</span>
                    </div>
                    <div class="next-level-chip">
                        <span>☆</span>
                        <span>+{{ $puntosParaSiguiente }} para subir de nivel</span>
                    </div>
                    <p class="points-sub">¡Solo faltan {{ $puntosParaSiguiente }} para el próximo nivel!</p>
                    <div class="progress-track">
                        <div class="progress-fill-orange" style="width: {{ $progresoPuntosPorcentaje }}%;"></div>
                    </div>
                </article>
            </div>
        </section>

        <!-- SECCIÓN ELIGE TU PRÓXIMA MISIÓN -->
        <section class="missions-section">
            <h2 class="missions-title">Elige tu próxima misión</h2>

            <div class="missions-grid">
                <a href="{{ route('estudiante.actividades', ['categoria' => 'matematicas']) }}" wire:navigate class="mission-card" style="text-decoration:none;color:inherit;">
                    <div class="mission-left">
                        <span class="mission-badge badge-blue">÷</span>
                        <span class="mission-tag tag-nuevo">✓ Nuevo</span>
                    </div>
                    <div class="mission-body">
                        <h3>Reto matemático</h3>
                        <p>10 preguntas · 5 min</p>
                    </div>
                </a>

                <a href="{{ route('estudiante.actividades', ['categoria' => 'lectura']) }}" wire:navigate class="mission-card purple-card" style="text-decoration:none;color:inherit;">
                    <div class="mission-left">
                        <span class="mission-badge badge-purple">Aa</span>
                        <span class="mission-tag tag-divertido">🏷️ Divertido</span>
                    </div>
                    <div class="mission-body">
                        <h3>Palabras mágicas</h3>
                        <p>Aprende vocabulario</p>
                    </div>
                </a>

                <a href="{{ route('estudiante.actividades', ['categoria' => 'ciencias']) }}" wire:navigate class="mission-card green-card" style="text-decoration:none;color:inherit;">
                    <div class="mission-left">
                        <span class="mission-badge badge-green">✦</span>
                        <span class="mission-tag tag-ciencia">🧪 Ciencia</span>
                    </div>
                    <div class="mission-body">
                        <h3>Pequeños científicos</h3>
                        <p>Descubre y responde</p>
                    </div>
                </a>

                <a href="{{ route('estudiante.logros') }}" wire:navigate class="mission-card orange-card" style="text-decoration:none;color:inherit;">
                    <div class="mission-left">
                        <span class="mission-badge badge-orange">★</span>
                        <span class="mission-tag tag-coleccion">⭐ Colección</span>
                    </div>
                    <div class="mission-body">
                        <h3>Mi colección</h3>
                        <p>{{ $insigniasObtenidas }} insignias obtenidas</p>
                    </div>
                </a>
            </div>
        </section>
    </main>
</div>