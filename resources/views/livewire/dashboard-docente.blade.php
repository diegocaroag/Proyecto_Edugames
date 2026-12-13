<?php

use App\Models\ActividadEvaluativa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;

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

    public function with(): array
    {
        $user = auth()->user();

        $totalActividades = Schema::hasTable('actividad_evaluativa')
            ? ActividadEvaluativa::count()
            : 0;

        $totalEstudiantes = Schema::hasTable('estudiante')
            ? DB::table('estudiante')->count()
            : 0;

        $totalEntregas = Schema::hasTable('respuesta_estudiante')
            ? DB::table('respuesta_estudiante')->count()
            : (Schema::hasTable('calificacion') ? DB::table('calificacion')->count() : 0);

        $porRevisar = Schema::hasTable('calificacion') && Schema::hasColumn('calificacion', 'estado')
            ? DB::table('calificacion')->where('estado', 'Pendiente')->count()
            : 0;

        $actividadesRecientes = Schema::hasTable('actividad_evaluativa')
            ? ActividadEvaluativa::orderByDesc('codigo_actividad')->limit(5)->get()
            : collect();

        $entregasRecientes = Schema::hasTable('calificacion')
            ? DB::table('calificacion')->limit(4)->get()
            : collect();

        return [
            'usuario' => $user,
            'totalActividades' => $totalActividades,
            'totalEstudiantes' => $totalEstudiantes,
            'totalEntregas' => $totalEntregas,
            'porRevisar' => $porRevisar,
            'actividadesRecientes' => $actividadesRecientes,
            'entregasRecientes' => $entregasRecientes,
        ];
    }
}; ?>

<div class="docente-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/dashboard-docente.css'])

    <header class="docente-navbar">
        <a href="{{ route('docente.dashboard') }}" wire:navigate class="docente-brand">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids">
        </a>

        <nav class="docente-nav-links">
            <a href="{{ route('docente.dashboard') }}" wire:navigate class="docente-nav-link active">
                <img src="{{ asset('assets/img/CasaDash.png') }}" alt="Inicio" class="docente-nav-icon">
                <span>Inicio</span>
            </a>
            <a href="{{ route('docente.actividades.index') }}" wire:navigate class="docente-nav-link">
                <img src="{{ asset('assets/img/ActividadesDash.png') }}" alt="Actividades" class="docente-nav-icon">
                <span>Actividades</span>
            </a>
            <a href="{{ route('docente.estudiantes.index') }}" wire:navigate class="docente-nav-link">
                <img src="{{ asset('assets/img/EstudiantesDash.png') }}" alt="Mis estudiantes" class="docente-nav-icon">
                <span>Mis estudiantes</span>
            </a>
        </nav>

        <div class="docente-profile-menu">
            <button type="button" wire:click="toggleMenu" class="docente-user-chip" style="display: inline-flex; align-items: center; gap: 0.55rem;">
                <img
                    src="{{ edugames_avatar_url($usuario) }}"
                    alt="Avatar de {{ $usuario?->nombre_usuario ?? 'Profe' }}"
                    style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; background: #FFFFFF; border: 1.5px solid #10B981; flex-shrink: 0;"
                >
                <span>Docente: {{ $usuario?->nombre_usuario ?? 'Profe' }}</span>
                <span>▾</span>
            </button>

            @if ($menuAbierto)
                <div class="docente-dropdown">
                    <a href="{{ route('settings.profile') }}" wire:navigate class="docente-dropdown-item">
                        Configurar perfil
                    </a>
                    <button type="button" wire:click="cerrarSesion" class="docente-dropdown-item danger">
                        Cerrar sesión
                    </button>
                </div>
            @endif
        </div>
    </header>

    <main class="docente-container">
        <section class="docente-hero">
            <div>
                <span class="docente-hero-pill">✨ Panel del Docente</span>
                <h1>¡Hola, Profe! Listo para enseñar jugando</h1>
                <p>Gestiona tus actividades evaluativas en <strong>actividad_evaluativa</strong> y revisa el avance de tus estudiantes.</p>
            </div>

            <div class="docente-hero-actions">
                <a href="{{ route('docente.actividades.index') }}" wire:navigate class="btn-docente-primary">
                    + Crear actividad
                </a>
                <a href="{{ route('docente.estudiantes.index') }}" wire:navigate class="btn-docente-secondary">
                    Mis estudiantes
                </a>
            </div>
        </section>

        <section class="docente-kpis">
            <div class="docente-kpi-card">
                <span class="docente-kpi-label">Actividades</span>
                <span class="docente-kpi-value">{{ $totalActividades }}</span>
                <span class="docente-kpi-sub">Registradas en actividad_evaluativa</span>
            </div>

            <div class="docente-kpi-card">
                <span class="docente-kpi-label">Estudiantes</span>
                <span class="docente-kpi-value">{{ $totalEstudiantes }}</span>
                <span class="docente-kpi-sub">Registrados en la plataforma</span>
            </div>

            <div class="docente-kpi-card">
                <span class="docente-kpi-label">Entregas / Respuestas</span>
                <span class="docente-kpi-value">{{ $totalEntregas }}</span>
                <span class="docente-kpi-sub">Actividad de los estudiantes</span>
            </div>

            <div class="docente-kpi-card">
                <span class="docente-kpi-label">Por revisar</span>
                <span class="docente-kpi-value">{{ $porRevisar }}</span>
                <span class="docente-kpi-sub">Tareas pendientes de revisión</span>
            </div>
        </section>

        <section class="docente-grid">
            <div class="docente-card">
                <div class="docente-card-header">
                    <h2>Actividades recientes</h2>
                    <a href="{{ route('docente.actividades.index') }}" wire:navigate class="docente-link-sm">
                        Ver todas →
                    </a>
                </div>

                <div class="docente-list">
                    @forelse ($actividadesRecientes as $act)
                        <div class="docente-item">
                            <div>
                                <div class="docente-item-title">{{ $act->nombre_actividad }}</div>
                                <div class="docente-item-meta">
                                    Código #{{ $act->codigo_actividad }} · Asignatura {{ $act->codigo_asignatura }} · Docente {{ $act->id_docente }}
                                </div>
                            </div>
                            <span class="docente-badge">{{ $act->tipo_actividad }}</span>
                        </div>
                    @empty
                        <div class="docente-empty">
                            Aún no hay actividades registradas. Haz clic en "+ Crear actividad" para empezar.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="docente-card">
                <div class="docente-card-header">
                    <h2>Revisión de estudiantes</h2>
                    <a href="{{ route('docente.estudiantes.index') }}" wire:navigate class="docente-link-sm">
                        Ir a Mis estudiantes →
                    </a>
                </div>

                @if ($entregasRecientes->isNotEmpty())
                    <div class="docente-list">
                        @foreach ($entregasRecientes as $entrega)
                            <div class="docente-item">
                                <div>
                                    <div class="docente-item-title">
                                        Estudiante #{{ $entrega->id_estudiante ?? '—' }} · Act. #{{ $entrega->codigo_actividad ?? '—' }}
                                    </div>
                                    <div class="docente-item-meta">
                                        Puntaje / Nota: {{ $entrega->puntaje ?? $entrega->nota ?? 'Sin registrar' }}
                                    </div>
                                </div>
                                <span class="docente-badge docente-badge-warn">
                                    {{ $entrega->estado ?? 'Registrada' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="docente-empty">
                        Desde <strong>Mis estudiantes</strong> podrás consultar las tareas realizadas y calificarlas.
                    </div>
                @endif
            </div>
        </section>
    </main>
</div>