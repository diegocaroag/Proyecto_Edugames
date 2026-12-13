<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;
    public string $tabActiva = 'actividades'; // 'estudiantes' | 'docentes' | 'actividades'
    public string $buscar = '';
    public string $filtroUso = 'todas'; // 'todas' | 'en_uso' | 'sin_uso_30'
    public bool $limpiezaAutomatica = false;
    public ?string $mensaje = null;

    public function mount(): void
    {
        $this->limpiezaAutomatica = (bool) Cache::get('edugames_admin_auto_depuracion_30d', false);

        if ($this->limpiezaAutomatica) {
            $eliminadas = $this->ejecutarDepuracion30Dias();
            if ($eliminadas > 0) {
                $this->mensaje = "Limpieza automática ejecutada: se eliminaron {$eliminadas} actividades con más de 30 días sin uso.";
            }
        }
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

    public function cambiarTab(string $tab): void
    {
        $this->tabActiva = $tab;
        $this->buscar = '';
    }

    public function toggleLimpiezaAutomatica(): void
    {
        $this->limpiezaAutomatica = ! $this->limpiezaAutomatica;
        Cache::forever('edugames_admin_auto_depuracion_30d', $this->limpiezaAutomatica);

        if ($this->limpiezaAutomatica) {
            $eliminadas = $this->ejecutarDepuracion30Dias();
            $this->mensaje = $eliminadas > 0
                ? "Limpieza automática activada. Se depuraron {$eliminadas} actividades inactivas (+30 días)."
                : 'Limpieza automática (+30 días sin uso) activada.';
        } else {
            $this->mensaje = 'Limpieza automática desactivada.';
        }
    }

    public function depurarAhora(): void
    {
        $eliminadas = $this->ejecutarDepuracion30Dias();
        $this->mensaje = $eliminadas > 0
            ? "Se eliminaron {$eliminadas} actividades con más de 30 días sin uso."
            : 'No había actividades con más de 30 días sin uso para eliminar.';
    }

    private function obtenerActividadesConEstado()
    {
        if (! Schema::hasTable('actividad_evaluativa')) {
            return collect();
        }

        $pkAct = Schema::hasColumn('actividad_evaluativa', 'codigo_actividad') ? 'codigo_actividad' : 'id';
        $limite30Dias = Carbon::now()->subDays(30);

        $ultimosUsos = [];
        if (Schema::hasTable('calificacion')) {
            $colFechaCal = null;
            foreach (['fecha_entrega', 'fecha_calificacion', 'fecha', 'created_at', 'updated_at'] as $col) {
                if (Schema::hasColumn('calificacion', $col)) {
                    $colFechaCal = $col;
                    break;
                }
            }

            foreach (DB::table('calificacion')->get() as $cal) {
                $cod = (string) ($cal->codigo_actividad ?? '');
                if ($cod === '') {
                    continue;
                }
                if ($colFechaCal && ! empty($cal->{$colFechaCal})) {
                    try {
                        $fecha = Carbon::parse($cal->{$colFechaCal});
                        if (! isset($ultimosUsos[$cod]) || $fecha->greaterThan($ultimosUsos[$cod])) {
                            $ultimosUsos[$cod] = $fecha;
                        }
                    } catch (\Throwable) {
                        $ultimosUsos[$cod] = $ultimosUsos[$cod] ?? Carbon::now();
                    }
                } else {
                    $ultimosUsos[$cod] = $ultimosUsos[$cod] ?? Carbon::now();
                }
            }
        }

        return DB::table('actividad_evaluativa')->orderByDesc($pkAct)->get()->map(function ($act) use ($pkAct, $ultimosUsos, $limite30Dias) {
            $codigo = (string) ($act->{$pkAct} ?? '');
            $nombre = (string) ($act->nombre_actividad ?? $act->nombre ?? ('Actividad #' . $codigo));
            $tipo = (string) ($act->tipo_actividad ?? 'Gamificada');
            $asig = (string) ($act->codigo_asignatura ?? '—');

            $fechaRef = $ultimosUsos[$codigo] ?? null;
            if (! $fechaRef) {
                foreach (['updated_at', 'created_at', 'fecha_creacion', 'fecha'] as $colAct) {
                    if (isset($act->{$colAct}) && ! empty($act->{$colAct})) {
                        try {
                            $fechaRef = Carbon::parse($act->{$colAct});
                            break;
                        } catch (\Throwable) {
                        }
                    }
                }
            }

            // Si no hay columna de fecha en actividad ni entregas registradas, se considera inactiva (+30 días)
            $sinUso30 = $fechaRef ? $fechaRef->lt($limite30Dias) : true;

            return [
                'codigo' => $codigo,
                'nombre' => $nombre,
                'tipo' => $tipo,
                'asignatura' => $asig,
                'ultimo_uso' => $fechaRef ? $fechaRef->format('d/m/Y') : 'Sin entregas (+30 días)',
                'sin_uso_30' => $sinUso30,
            ];
        });
    }

    private function ejecutarDepuracion30Dias(): int
    {
        if (! Schema::hasTable('actividad_evaluativa')) {
            return 0;
        }

        $pkAct = Schema::hasColumn('actividad_evaluativa', 'codigo_actividad') ? 'codigo_actividad' : 'id';
        $codigosEliminar = $this->obtenerActividadesConEstado()
            ->where('sin_uso_30', true)
            ->pluck('codigo')
            ->filter()
            ->values()
            ->all();

        if (empty($codigosEliminar)) {
            return 0;
        }

        return DB::table('actividad_evaluativa')->whereIn($pkAct, $codigosEliminar)->delete();
    }

    public function with(): array
    {
        $user = Auth::user();

        $totalPersonas = Schema::hasTable('persona') ? DB::table('persona')->count() : 0;
        $totalRoles = Schema::hasTable('rol') ? DB::table('rol')->count() : 0;
        $totalDocentes = Schema::hasTable('docente') ? DB::table('docente')->count() : 0;
        $totalEstudiantes = Schema::hasTable('estudiante') ? DB::table('estudiante')->count() : 0;

        $personasMap = [];
        if (Schema::hasTable('persona')) {
            $pkPer = Schema::hasColumn('persona', 'id_persona') ? 'id_persona' : 'id';
            foreach (DB::table('persona')->get() as $p) {
                $idP = (string) ($p->{$pkPer} ?? '');
                if ($idP !== '') {
                    $personasMap[$idP] = trim(($p->nombres ?? $p->nombre ?? '') . ' ' . ($p->apellidos ?? $p->apellido ?? ''));
                }
            }
        }

        $actividadesTodas = $this->obtenerActividadesConEstado();
        $totalActividades = $actividadesTodas->count();
        $totalSinUso30 = $actividadesTodas->where('sin_uso_30', true)->count();

        $q = mb_strtolower(trim($this->buscar));

        // Filtrado de actividades
        $actividadesFiltradas = $actividadesTodas->filter(function ($item) use ($q) {
            if ($this->filtroUso === 'en_uso' && $item['sin_uso_30']) {
                return false;
            }
            if ($this->filtroUso === 'sin_uso_30' && ! $item['sin_uso_30']) {
                return false;
            }
            if ($q !== '' && ! str_contains(mb_strtolower($item['codigo'] . ' ' . $item['nombre'] . ' ' . $item['tipo']), $q)) {
                return false;
            }
            return true;
        })->values();

        // Listado de estudiantes
        $estudiantesLista = collect();
        if (Schema::hasTable('estudiante')) {
            foreach (DB::table('estudiante')->get() as $e) {
                $idEst = (string) ($e->id_estudiante ?? $e->id ?? '—');
                $idPer = (string) ($e->id_persona ?? '');
                $nombre = ($idPer !== '' && ! empty($personasMap[$idPer])) ? $personasMap[$idPer] : ('Estudiante #' . $idEst);
                $curso = (string) ($e->codigo_curso ?? $e->id_curso ?? '—');
                $estado = (string) ($e->estado ?? 'Activo');

                if ($q !== '' && ! str_contains(mb_strtolower($idEst . ' ' . $nombre . ' ' . $curso), $q)) {
                    continue;
                }

                $estudiantesLista->push([
                    'id' => $idEst,
                    'nombre' => $nombre,
                    'curso' => $curso,
                    'estado' => $estado,
                ]);
            }
        }

        // Listado de docentes
        $docentesLista = collect();
        if (Schema::hasTable('docente')) {
            foreach (DB::table('docente')->get() as $d) {
                $idDoc = (string) ($d->id_docente ?? $d->id ?? '—');
                $idPer = (string) ($d->id_persona ?? '');
                $nombre = ($idPer !== '' && ! empty($personasMap[$idPer])) ? $personasMap[$idPer] : ('Docente #' . $idDoc);
                $esp = (string) ($d->especialidad ?? 'General');

                if ($q !== '' && ! str_contains(mb_strtolower($idDoc . ' ' . $nombre . ' ' . $esp), $q)) {
                    continue;
                }

                $docentesLista->push([
                    'id' => $idDoc,
                    'nombre' => $nombre,
                    'especialidad' => $esp,
                ]);
            }
        }

        return [
            'usuario' => $user,
            'totalPersonas' => $totalPersonas,
            'totalRoles' => $totalRoles,
            'totalDocentes' => $totalDocentes,
            'totalEstudiantes' => $totalEstudiantes,
            'totalActividades' => $totalActividades,
            'totalSinUso30' => $totalSinUso30,
            'actividadesFiltradas' => $actividadesFiltradas,
            'estudiantesLista' => $estudiantesLista,
            'docentesLista' => $docentesLista,
        ];
    }
}; ?>

<div class="adm-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/dashboard-admin.css'])

    <header class="adm-navbar">
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="adm-brand">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids">
        </a>

        <nav class="adm-nav-links">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="adm-nav-link active">
                <span>Inicio</span>
            </a>
            <a href="{{ route('roles.index') }}" wire:navigate class="adm-nav-link">
                <span>Roles</span>
            </a>
            <a href="{{ route('personas.index') }}" wire:navigate class="adm-nav-link">
                <span>Personas</span>
            </a>
            <a href="{{ route('usuarios.index') }}" wire:navigate class="adm-nav-link">
                <span>Usuarios</span>
            </a>
        </nav>

        <div class="adm-profile-menu">
            <button type="button" wire:click="toggleMenu" class="adm-account-btn">
                <img
                    src="{{ edugames_avatar_url($usuario) }}"
                    alt="Avatar de {{ $usuario?->nombre_usuario ?? 'Admin' }}"
                    class="adm-account-avatar"
                >
                <div>
                    <span class="adm-account-title">{{ $usuario?->nombre_usuario ?? 'Administrador' }}</span>
                    <span class="adm-account-sub">Administrador</span>
                </div>
                <span>▾</span>
            </button>

            @if ($menuAbierto)
                <div class="adm-dropdown">
                    <a href="{{ route('settings.profile') }}" wire:navigate class="adm-dropdown-item">
                        Configurar perfil
                    </a>
                    <button type="button" wire:click="cerrarSesion" class="adm-dropdown-item danger">
                        Cerrar sesión
                    </button>
                </div>
            @endif
        </div>
    </header>

    <main class="adm-container">
        <section class="adm-hero">
            <div>
                <span class="adm-hero-pill">ADMINISTRACIÓN GENERAL</span>
                <h1>Panel de Administración — EduGames Kids</h1>
                <p>Gestiona roles, personas y usuarios, y supervisa el uso de las actividades en la plataforma.</p>
            </div>

            <div class="adm-hero-actions">
                <a href="{{ route('roles.index') }}" wire:navigate class="btn-adm-white">
                    CRUD de Roles →
                </a>
                <a href="{{ route('personas.index') }}" wire:navigate class="btn-adm-white">
                    CRUD de Personas →
                </a>
            </div>
        </section>

        @if ($mensaje)
            <div class="adm-alert">{{ $mensaje }}</div>
        @endif

        <section class="adm-kpis">
            <div class="adm-kpi-card">
                <span class="adm-kpi-label">Total Personas</span>
                <span class="adm-kpi-value">{{ $totalPersonas }}</span>
                <span class="adm-kpi-sub">Registradas en sistema</span>
            </div>

            <div class="adm-kpi-card">
                <span class="adm-kpi-label">Docentes</span>
                <span class="adm-kpi-value">{{ $totalDocentes }}</span>
                <span class="adm-kpi-sub">Equipo educativo activo</span>
            </div>

            <div class="adm-kpi-card">
                <span class="adm-kpi-label">Estudiantes</span>
                <span class="adm-kpi-value">{{ $totalEstudiantes }}</span>
                <span class="adm-kpi-sub">Aprendices registrados</span>
            </div>

            <div class="adm-kpi-card">
                <span class="adm-kpi-label">Actividades</span>
                <span class="adm-kpi-value">{{ $totalActividades }}</span>
                <span class="adm-kpi-sub warn">{{ $totalSinUso30 }} sin uso +30 días</span>
            </div>
        </section>

        <section class="adm-crud-grid">
            <div class="adm-card">
                <div class="adm-card-top">
                    <h3>CRUD de Roles</h3>
                    <span class="adm-muted">{{ $totalRoles }} roles configurados</span>
                </div>
                <p>Define permisos y administra los perfiles de acceso de la plataforma.</p>
                <a href="{{ route('roles.index') }}" wire:navigate class="adm-crud-link">
                    <span>Ir a CRUD de Roles</span>
                    <span>→</span>
                </a>
            </div>

            <div class="adm-card">
                <div class="adm-card-top">
                    <h3>CRUD de Personas y Usuarios</h3>
                    <span class="adm-muted">{{ $totalPersonas }} personas registradas</span>
                </div>
                <p>Administra la información personal, credenciales y estado de cada cuenta.</p>
                <div class="adm-dual-links">
                    <a href="{{ route('personas.index') }}" wire:navigate class="adm-crud-link">
                        <span>Ir a CRUD de Personas</span>
                        <span>→</span>
                    </a>
                    <a href="{{ route('usuarios.index') }}" wire:navigate class="adm-crud-link">
                        <span>Ir a Usuarios</span>
                        <span>→</span>
                    </a>
                </div>
            </div>
        </section>

        <section class="adm-card">
            <div class="adm-supervision-head">
                <div>
                    <h2>Estudiantes, Docentes y Uso de Actividades</h2>
                    <p>Consulta la comunidad y supervisa el ciclo de vida del contenido educativo.</p>
                </div>

                <div class="adm-tabs">
                    <button
                        type="button"
                        wire:click="cambiarTab('estudiantes')"
                        class="adm-tab {{ $tabActiva === 'estudiantes' ? 'active' : '' }}"
                    >
                        Estudiantes ({{ $totalEstudiantes }})
                    </button>
                    <button
                        type="button"
                        wire:click="cambiarTab('docentes')"
                        class="adm-tab {{ $tabActiva === 'docentes' ? 'active' : '' }}"
                    >
                        Docentes ({{ $totalDocentes }})
                    </button>
                    <button
                        type="button"
                        wire:click="cambiarTab('actividades')"
                        class="adm-tab {{ $tabActiva === 'actividades' ? 'active' : '' }}"
                    >
                        Actividades ({{ $totalActividades }})
                    </button>
                </div>
            </div>

            @if ($tabActiva === 'actividades')
                <div class="adm-activity-layout">
                    <div>
                        <div class="adm-toolbar">
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="buscar"
                                placeholder="Buscar actividad por nombre, código o tipo..."
                                class="adm-input"
                            >

                            <div class="adm-filter-pills">
                                <button
                                    type="button"
                                    wire:click="$set('filtroUso', 'todas')"
                                    class="adm-pill-btn {{ $filtroUso === 'todas' ? 'active' : '' }}"
                                >
                                    Todas
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('filtroUso', 'en_uso')"
                                    class="adm-pill-btn {{ $filtroUso === 'en_uso' ? 'active' : '' }}"
                                >
                                    En uso
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('filtroUso', 'sin_uso_30')"
                                    class="adm-pill-btn {{ $filtroUso === 'sin_uso_30' ? 'active' : '' }}"
                                >
                                    Sin uso +30 días
                                </button>
                            </div>
                        </div>

                        <div class="adm-table-wrap">
                            <table class="adm-table">
                                <thead>
                                    <tr>
                                        <th>Actividad</th>
                                        <th>Tipo</th>
                                        <th>Último uso</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($actividadesFiltradas as $act)
                                        <tr>
                                            <td>
                                                <strong>{{ $act['nombre'] }}</strong>
                                                <div class="adm-sub-cell">ACT-{{ $act['codigo'] }} · Asig. {{ $act['asignatura'] }}</div>
                                            </td>
                                            <td>{{ $act['tipo'] }}</td>
                                            <td>{{ $act['ultimo_uso'] }}</td>
                                            <td>
                                                @if ($act['sin_uso_30'])
                                                    <span class="adm-badge warn">Sin uso +30 días</span>
                                                @else
                                                    <span class="adm-badge ok">En uso</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="adm-empty">No hay actividades que coincidan con el filtro.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <aside class="adm-cleanup-box">
                        <div class="adm-cleanup-head">
                            <h4>Limpieza automática (+30 días sin uso)</h4>
                            <button
                                type="button"
                                wire:click="toggleLimpiezaAutomatica"
                                class="adm-switch {{ $limpiezaAutomatica ? 'on' : '' }}"
                                title="Activar o desactivar limpieza automática"
                            >
                                <span></span>
                            </button>
                        </div>

                        <div class="adm-cleanup-status">
                            Estado: <strong>{{ $limpiezaAutomatica ? 'Activada' : 'Desactivada' }}</strong>
                        </div>

                        <p class="adm-cleanup-desc">
                            Al activarla, se eliminarán automáticamente las actividades que lleven más de 30 días sin uso.
                        </p>

                        <div class="adm-cleanup-count">
                            {{ $totalSinUso30 }} {{ $totalSinUso30 === 1 ? 'actividad cumple' : 'actividades cumplen' }} el criterio
                        </div>

                        <button
                            type="button"
                            wire:click="depurarAhora"
                            wire:confirm="¿Seguro que deseas eliminar las actividades sin uso durante más de 30 días? Esta acción no se puede deshacer."
                            class="btn-adm-danger"
                            {{ $totalSinUso30 === 0 ? 'disabled' : '' }}
                        >
                            Depurar +30 días ({{ $totalSinUso30 }})
                        </button>
                    </aside>
                </div>
            @elseif ($tabActiva === 'estudiantes')
                <div class="adm-toolbar">
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="buscar"
                        placeholder="Buscar estudiante por nombre, ID o curso..."
                        class="adm-input"
                    >
                </div>

                <div class="adm-table-wrap">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>ID Estudiante</th>
                                <th>Nombre</th>
                                <th>Curso</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($estudiantesLista as $est)
                                <tr>
                                    <td><strong>EST-{{ $est['id'] }}</strong></td>
                                    <td>{{ $est['nombre'] }}</td>
                                    <td>Cód. {{ $est['curso'] }}</td>
                                    <td><span class="adm-badge ok">{{ $est['estado'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="adm-empty">No se encontraron estudiantes.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="adm-toolbar">
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="buscar"
                        placeholder="Buscar docente por nombre, ID o especialidad..."
                        class="adm-input"
                    >
                </div>

                <div class="adm-table-wrap">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>ID Docente</th>
                                <th>Nombre</th>
                                <th>Especialidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($docentesLista as $doc)
                                <tr>
                                    <td><strong>DOC-{{ $doc['id'] }}</strong></td>
                                    <td>{{ $doc['nombre'] }}</td>
                                    <td>{{ $doc['especialidad'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="adm-empty">No se encontraron docentes.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
</div>