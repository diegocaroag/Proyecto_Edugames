<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;
    public string $buscar = '';
    public string $cursoSeleccionado = '';
    public string $actividadSeleccionada = '';
    public ?array $detalleEntrega = null;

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

    public function verDetalle(array $payload): void
    {
        $this->detalleEntrega = $payload;
    }

    public function cerrarDetalle(): void
    {
        $this->detalleEntrega = null;
    }

    public function with(): array
    {
        $cursosMap = [];
        if (Schema::hasTable('curso')) {
            foreach (DB::table('curso')->get() as $c) {
                $codCurso = $c->codigo_curso ?? $c->id_curso ?? $c->id ?? null;
                if ($codCurso !== null) {
                    $nombreCurso = $c->nombre_curso ?? $c->nombre ?? ('Curso #' . $codCurso);
                    $cursosMap[(string) $codCurso] = [
                        'codigo' => (string) $codCurso,
                        'nombre' => (string) $nombreCurso,
                    ];
                }
            }
        }

        $personasMap = [];
        if (Schema::hasTable('persona')) {
            foreach (DB::table('persona')->get() as $p) {
                $idPer = $p->id_persona ?? $p->id ?? null;
                if ($idPer !== null) {
                    $nombres = trim((string) ($p->nombres ?? $p->nombre ?? ''));
                    $apellidos = trim((string) ($p->apellidos ?? $p->apellido ?? ''));
                    $nombreCompleto = trim($nombres . ' ' . $apellidos);
                    $personasMap[(string) $idPer] = $nombreCompleto !== '' ? $nombreCompleto : ('Persona #' . $idPer);
                }
            }
        }

        $estudiantesMap = [];
        if (Schema::hasTable('estudiante')) {
            foreach (DB::table('estudiante')->get() as $e) {
                $idEst = $e->id_estudiante ?? $e->id ?? null;
                if ($idEst !== null) {
                    $idPer = $e->id_persona ?? null;
                    $codCurso = $e->codigo_curso ?? $e->id_curso ?? null;
                    $estadoRaw = $e->estado ?? $e->activo ?? 'Activo';

                    if (is_bool($estadoRaw) || is_numeric($estadoRaw)) {
                        $estadoTexto = ((int) $estadoRaw === 1) ? 'Activo' : 'Inactivo';
                    } else {
                        $estadoTexto = ucfirst(strtolower(trim((string) $estadoRaw)));
                        if ($estadoTexto === '') {
                            $estadoTexto = 'Activo';
                        }
                    }

                    $estudiantesMap[(string) $idEst] = [
                        'id_estudiante' => (string) $idEst,
                        'id_persona' => $idPer !== null ? (string) $idPer : '—',
                        'nombre_estudiante' => $idPer !== null && isset($personasMap[(string) $idPer])
                            ? $personasMap[(string) $idPer]
                            : ('Estudiante #' . $idEst),
                        'codigo_curso' => $codCurso !== null ? (string) $codCurso : '0',
                        'estado' => $estadoTexto,
                    ];
                }
            }
        }

        $actividadesMap = [];
        if (Schema::hasTable('actividad_evaluativa')) {
            foreach (DB::table('actividad_evaluativa')->get() as $a) {
                $codAct = $a->codigo_actividad ?? $a->id ?? null;
                if ($codAct !== null) {
                    $actividadesMap[(string) $codAct] = (string) ($a->nombre_actividad ?? ('Actividad #' . $codAct));
                }
            }
        }

        $registros = collect();
        if (Schema::hasTable('calificacion')) {
            foreach (DB::table('calificacion')->get() as $cal) {
                $idEst = (string) ($cal->id_estudiante ?? '');
                $codAct = (string) ($cal->codigo_actividad ?? '');

                $est = $estudiantesMap[$idEst] ?? [
                    'id_estudiante' => $idEst !== '' ? $idEst : '—',
                    'id_persona' => '—',
                    'nombre_estudiante' => 'Estudiante #' . ($idEst !== '' ? $idEst : '—'),
                    'codigo_curso' => '0',
                    'estado' => 'Activo',
                ];

                $codCurso = (string) ($cal->codigo_curso ?? $cal->id_curso ?? $est['codigo_curso'] ?? '0');
                $nombreCurso = $cursosMap[$codCurso]['nombre'] ?? ($codCurso !== '0' ? 'Curso #' . $codCurso : 'Sin curso asignado');
                $nombreActividad = $actividadesMap[$codAct] ?? ($codAct !== '' ? 'Actividad #' . $codAct : 'Actividad evaluativa');
                $puntajeRaw = $cal->puntaje ?? $cal->nota ?? $cal->calificacion ?? '—';

                $puntajeTexto = is_numeric($puntajeRaw)
                    ? ((fmod((float) $puntajeRaw, 1.0) === 0.0) ? ((int) $puntajeRaw) . ' pts' : number_format((float) $puntajeRaw, 2) . ' pts')
                    : (string) $puntajeRaw;

                if ($this->cursoSeleccionado !== '' && $codCurso !== $this->cursoSeleccionado) {
                    continue;
                }

                if ($this->actividadSeleccionada !== '' && $codAct !== $this->actividadSeleccionada) {
                    continue;
                }

                if (trim($this->buscar) !== '') {
                    $q = mb_strtolower(trim($this->buscar));
                    $cadena = mb_strtolower(
                        $est['id_estudiante'] . ' ' .
                        $est['id_persona'] . ' ' .
                        $est['nombre_estudiante'] . ' ' .
                        $codCurso . ' ' .
                        $nombreCurso . ' ' .
                        $nombreActividad
                    );
                    if (! str_contains($cadena, $q)) {
                        continue;
                    }
                }

                $registros->push([
                    'id_estudiante' => $est['id_estudiante'],
                    'id_persona' => $est['id_persona'],
                    'nombre_estudiante' => $est['nombre_estudiante'],
                    'actividad' => $nombreActividad,
                    'codigo_curso' => $codCurso,
                    'nombre_curso' => $nombreCurso,
                    'estado' => $est['estado'],
                    'puntaje' => $puntajeTexto,
                ]);
            }
        }

        $gruposPorCurso = $registros->groupBy('codigo_curso')->map(function ($items, $codCurso) use ($cursosMap) {
            $first = $items->first();
            $nombreCurso = $cursosMap[$codCurso]['nombre'] ?? ($first['nombre_curso'] ?? ('Curso #' . $codCurso));

            return [
                'codigo_curso' => (string) $codCurso,
                'nombre_curso' => (string) $nombreCurso,
                'estudiantes_count' => $items->pluck('id_estudiante')->unique()->count(),
                'entregas_count' => $items->count(),
                'items' => $items->values()->all(),
            ];
        })->values();

        return [
            'usuario' => auth()->user(),
            'cursosOpciones' => collect($cursosMap)->values(),
            'actividadesOpciones' => collect($actividadesMap)->map(fn ($nombre, $cod) => ['codigo' => $cod, 'nombre' => $nombre])->values(),
            'gruposPorCurso' => $gruposPorCurso,
            'totalCursos' => $gruposPorCurso->count(),
            'totalEstudiantes' => $registros->pluck('id_estudiante')->unique()->count(),
            'totalEntregas' => $registros->count(),
        ];
    }
}; ?>

<div class="est-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/estudiantes-docente.css'])

    <header class="est-navbar">
        <a href="{{ route('docente.dashboard') }}" wire:navigate class="est-brand">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids">
        </a>

        <nav class="est-nav-links">
            <a href="{{ route('docente.dashboard') }}" wire:navigate class="est-nav-link">
                <img src="{{ asset('assets/img/CasaDash.png') }}" alt="Inicio" class="est-nav-icon">
                <span>Inicio</span>
            </a>
            <a href="{{ route('docente.actividades.index') }}" wire:navigate class="est-nav-link">
                <img src="{{ asset('assets/img/ActividadesDash.png') }}" alt="Actividades" class="est-nav-icon">
                <span>Actividades</span>
            </a>
            <a href="{{ route('docente.estudiantes.index') }}" wire:navigate class="est-nav-link active">
                <img src="{{ asset('assets/img/EstudiantesDash.png') }}" alt="Mis estudiantes" class="est-nav-icon">
                <span>Mis estudiantes</span>
            </a>
        </nav>

        <div class="est-profile-menu">
            <button type="button" wire:click="toggleMenu" class="est-account-btn">
                <img
                    src="{{ edugames_avatar_url($usuario) }}"
                    alt="Avatar de {{ $usuario?->nombre_usuario ?? 'Docente' }}"
                    style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; background: #FFFFFF; border: 1.5px solid #A7F3D0;"
                >
                <div>
                    <span class="est-account-title">{{ $usuario?->nombre_usuario ?? 'Docente' }}</span>
                    <span class="est-account-sub">Mi cuenta</span>
                </div>
                <span>▾</span>
            </button>

            @if ($menuAbierto)
                <div class="est-dropdown">
                    <a href="{{ route('settings.profile') }}" wire:navigate class="est-dropdown-item">
                        Configurar perfil
                    </a>
                    <button type="button" wire:click="cerrarSesion" class="est-dropdown-item danger">
                        Cerrar sesión
                    </button>
                </div>
            @endif
        </div>
    </header>

    <main class="est-container">
        <section class="est-hero">
            <h1>Mis estudiantes y tareas realizadas</h1>
            <p>Consulta los estudiantes que completaron actividades, su curso, estado y puntajes obtenidos.</p>
        </section>

        <section class="est-filter-card">
            <div class="est-filter-group">
                <label for="buscarEst">Buscar estudiante o curso</label>
                <input
                    id="buscarEst"
                    type="text"
                    wire:model.live.debounce.250ms="buscar"
                    placeholder="Nombre, ID de estudiante o curso"
                    class="est-input"
                >
            </div>

            <div class="est-filter-group">
                <label for="filtroCurso">Curso</label>
                <select id="filtroCurso" wire:model.live="cursoSeleccionado" class="est-select">
                    <option value="">Todos los cursos</option>
                    @foreach ($cursosOpciones as $cOp)
                        <option value="{{ $cOp['codigo'] }}">
                            Cód. {{ $cOp['codigo'] }} — {{ $cOp['nombre'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="est-filter-group">
                <label for="filtroActividad">Actividad</label>
                <select id="filtroActividad" wire:model.live="actividadSeleccionada" class="est-select">
                    <option value="">Todas las actividades</option>
                    @foreach ($actividadesOpciones as $aOp)
                        <option value="{{ $aOp['codigo'] }}">{{ $aOp['nombre'] }}</option>
                    @endforeach
                </select>
            </div>
        </section>

        <div class="est-summary-bar">
            <span class="est-summary-title">Estudiantes con actividades realizadas</span>
            <span class="est-summary-stats">
                {{ $totalCursos }} {{ $totalCursos === 1 ? 'curso' : 'cursos' }} ·
                {{ $totalEstudiantes }} {{ $totalEstudiantes === 1 ? 'estudiante' : 'estudiantes' }} ·
                {{ $totalEntregas }} {{ $totalEntregas === 1 ? 'entrega' : 'entregas' }}
            </span>
        </div>

        @forelse ($gruposPorCurso as $grupo)
            <section class="est-course-card">
                <div class="est-course-header">
                    <div class="est-course-left">
                        <span class="est-cod-badge">CÓD. {{ $grupo['codigo_curso'] }}</span>
                        <div>
                            <div class="est-course-name">
                                Curso #{{ $grupo['codigo_curso'] }} — {{ $grupo['nombre_curso'] }}
                            </div>
                            <div class="est-course-sub">Estudiantes que completaron actividades en este curso</div>
                        </div>
                    </div>

                    <div class="est-course-meta">
                        {{ $grupo['estudiantes_count'] }} {{ $grupo['estudiantes_count'] === 1 ? 'estudiante' : 'estudiantes' }} ·
                        {{ $grupo['entregas_count'] }} {{ $grupo['entregas_count'] === 1 ? 'entrega' : 'entregas' }}
                    </div>
                </div>

                <div class="est-table-wrap">
                    <table class="est-table">
                        <thead>
                            <tr>
                                <th>Identificación</th>
                                <th>Estudiante / Actividad</th>
                                <th>Curso</th>
                                <th>Estado</th>
                                <th>Puntaje</th>
                                <th style="text-align: right;">Entrega</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($grupo['items'] as $fila)
                                <tr>
                                    <td>
                                        <span class="est-id-main">EST-{{ $fila['id_estudiante'] }}</span>
                                        <span class="est-id-sub">PER-{{ $fila['id_persona'] }}</span>
                                    </td>
                                    <td>
                                        <span class="est-student-name">{{ $fila['nombre_estudiante'] }}</span>
                                        <span class="est-activity-name">{{ $fila['actividad'] }}</span>
                                    </td>
                                    <td>Cód. {{ $fila['codigo_curso'] }} — {{ $fila['nombre_curso'] }}</td>
                                    <td>
                                        <span class="est-status-pill {{ strtolower($fila['estado']) === 'inactivo' ? 'inactivo' : 'activo' }}">
                                            {{ $fila['estado'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="est-score">{{ $fila['puntaje'] }}</span>
                                    </td>
                                    <td style="text-align: right;">
                                        <button
                                            type="button"
                                            wire:click="verDetalle(@js($fila))"
                                            class="btn-est-detail"
                                        >
                                            Ver detalle →
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="est-empty-box">
                No se encontraron estudiantes con actividades realizadas para los filtros seleccionados.
            </div>
        @endforelse

        <div class="est-footer-bar">
            <span>Mostrando los estudiantes con entregas en los cursos seleccionados.</span>
            <span>{{ $totalEntregas }} {{ $totalEntregas === 1 ? 'registro' : 'registros' }}</span>
        </div>
    </main>

    @if ($detalleEntrega)
        <div class="est-modal-backdrop" wire:click.self="cerrarDetalle">
            <div class="est-modal-card">
                <div class="est-modal-header">
                    <h3>Detalle de entrega</h3>
                    <button type="button" wire:click="cerrarDetalle" class="btn-est-close">✕</button>
                </div>

                <div class="est-modal-rows">
                    <div><strong>Estudiante:</strong> {{ $detalleEntrega['nombre_estudiante'] }}</div>
                    <div><strong>ID Estudiante:</strong> {{ $detalleEntrega['id_estudiante'] }} · <strong>ID Persona:</strong> {{ $detalleEntrega['id_persona'] }}</div>
                    <div><strong>Curso:</strong> Cód. {{ $detalleEntrega['codigo_curso'] }} — {{ $detalleEntrega['nombre_curso'] }}</div>
                    <div><strong>Actividad:</strong> {{ $detalleEntrega['actividad'] }}</div>
                    <div><strong>Estado del estudiante:</strong> {{ $detalleEntrega['estado'] }}</div>
                    <div><strong>Puntaje:</strong> {{ $detalleEntrega['puntaje'] }}</div>
                </div>
            </div>
        </div>
    @endif
</div>