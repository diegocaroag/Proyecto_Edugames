<?php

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

    private function construirDatosLogros($user): array
    {
        $nombre = $user?->nombre_usuario ?? $user?->name ?? 'Estudiante';
        $idEstudiante = $this->resolverIdEstudiante($user);

        $actividadesHechas = collect();
        $historialPuntaje = collect();
        $materias = collect();
        $mejoras = collect();
        $insignias = collect();
        $puntosTotales = 0;

        if ($idEstudiante) {
            // 1. Actividades realizadas y calificaciones desde `calificacion` + `actividad_evaluativa` + `asignatura`
            if (Schema::hasTable('calificacion')) {
                $colEstCal = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('calificacion', $c));

                if ($colEstCal) {
                    $queryCal = DB::table('calificacion')->where($colEstCal, $idEstudiante);

                    $colActCal = collect(['id_actividad', 'actividad_evaluativa_id', 'codigo_actividad'])
                        ->first(fn ($c) => Schema::hasColumn('calificacion', $c));

                    if ($colActCal && Schema::hasTable('actividad_evaluativa')) {
                        $pkAct = Schema::hasColumn('actividad_evaluativa', 'id_actividad') ? 'id_actividad' : 'id';
                        $queryCal->leftJoin('actividad_evaluativa as ae', "calificacion.$colActCal", '=', "ae.$pkAct");

                        $colAsigAct = collect(['id_asignatura', 'asignatura_id'])
                            ->first(fn ($c) => Schema::hasColumn('actividad_evaluativa', $c));

                        if ($colAsigAct && Schema::hasTable('asignatura')) {
                            $pkAsig = Schema::hasColumn('asignatura', 'id_asignatura') ? 'id_asignatura' : 'id';
                            $queryCal->leftJoin('asignatura as asig', "ae.$colAsigAct", '=', "asig.$pkAsig");
                        }
                    }

                    $ordenCol = collect(['calificacion.id_calificacion', 'calificacion.id', 'calificacion.created_at', "calificacion.$colEstCal"])
                        ->first(fn ($c) => Schema::hasColumn('calificacion', str_replace('calificacion.', '', $c)));

                    $filasCal = $queryCal
                        ->orderByDesc($ordenCol)
                        ->get();

                    foreach ($filasCal as $idx => $fila) {
                        $pts = (int) ($fila->puntaje ?? $fila->puntos ?? $fila->calificacion ?? $fila->nota ?? 0);
                        $aciertos = (int) ($fila->aciertos ?? $fila->correctas ?? 0);
                        $totalPreg = max(0, (int) ($fila->total_preguntas ?? $fila->total ?? 0));
                        $porcentaje = isset($fila->porcentaje)
                            ? (int) $fila->porcentaje
                            : ($totalPreg > 0 ? (int) round(($aciertos / $totalPreg) * 100) : min(100, max(0, $pts)));

                        $tituloAct = (string) ($fila->titulo ?? $fila->nombre_actividad ?? $fila->nombre ?? ('Actividad #' . ($idx + 1)));
                        $materia = (string) ($fila->nombre_asignatura ?? $fila->asignatura ?? $fila->materia ?? 'General');
                        $fecha = (string) ($fila->created_at ?? $fila->fecha ?? '');

                        $actividadesHechas->push([
                            'titulo' => $tituloAct,
                            'materia' => $materia,
                            'porcentaje' => min(100, max(0, $porcentaje)),
                            'puntaje' => $pts,
                            'estado' => $porcentaje >= 70 ? 'Completada' : 'Por reforzar',
                            'fecha' => $fecha,
                        ]);
                    }
                }
            }

            // 2. Historial de puntaje desde `historial_pun`
            if (Schema::hasTable('historial_pun')) {
                $colEstHist = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('historial_pun', $c));

                if ($colEstHist) {
                    $ordenHist = collect(['id_historial', 'id', 'created_at', 'fecha', $colEstHist])
                        ->first(fn ($c) => Schema::hasColumn('historial_pun', $c));

                    $filasHist = DB::table('historial_pun')
                        ->where($colEstHist, $idEstudiante)
                        ->orderBy($ordenHist)
                        ->get();

                    $acumulado = 0;
                    foreach ($filasHist as $idx => $h) {
                        $delta = (int) ($h->puntos ?? $h->puntaje ?? $h->cambio ?? $h->valor ?? 0);
                        $acumulado = isset($h->puntaje_total) || isset($h->total_puntos)
                            ? (int) ($h->puntaje_total ?? $h->total_puntos)
                            : ($acumulado + $delta);

                        $actividadHist = (string) ($h->descripcion ?? $h->motivo ?? $h->actividad ?? ('Registro #' . ($idx + 1)));
                        $fechaHist = (string) ($h->created_at ?? $h->fecha ?? '');
                        $signo = $delta >= 0 ? '+' : '';

                        $historialPuntaje->push([
                            'actividad' => $actividadHist,
                            'cambio' => $signo . $delta . ' pts',
                            'puntaje_final' => $acumulado,
                            'detalle' => (string) ($h->detalle ?? 'Registro de puntaje'),
                            'fecha' => $fechaHist,
                        ]);
                    }

                    if ($filasHist->isNotEmpty()) {
                        $puntosTotales = max(0, $acumulado);
                    }
                }
            }

            // Si no había historial_pun pero sí calificaciones, sumar puntajes de calificaciones
            if ($puntosTotales === 0 && $actividadesHechas->isNotEmpty()) {
                $puntosTotales = (int) $actividadesHechas->sum('puntaje');
            }

            // 3. Avance por materia agrupado desde las actividades realizadas
            if ($actividadesHechas->isNotEmpty()) {
                $paleta = [
                    ['bg' => '#2563EB', 'icono' => '÷'],
                    ['bg' => '#F97316', 'icono' => 'Aa'],
                    ['bg' => '#10B981', 'icono' => '✦'],
                    ['bg' => '#8B5CF6', 'icono' => '★'],
                ];

                $porMateria = $actividadesHechas->groupBy('materia');
                $iMat = 0;
                foreach ($porMateria as $nombreMateria => $itemsMateria) {
                    $prom = (int) round($itemsMateria->avg('porcentaje'));
                    $estilo = $paleta[$iMat % count($paleta)];
                    $iMat++;

                    $materias->push([
                        'nombre' => $nombreMateria,
                        'icono' => $estilo['icono'],
                        'bg_icono' => $estilo['bg'],
                        'porcentaje' => $prom,
                        'resumen' => $itemsMateria->count() . ' actividad(es) registrada(s)',
                        'etiqueta' => $prom >= 70 ? '¡Buen avance!' : 'Por practicar',
                        'color_etiqueta' => $prom >= 70 ? '#059669' : '#D97706',
                    ]);
                }

                // 4. Mejora cuando hay al menos 2 registros en la misma actividad/materia
                foreach ($porMateria as $nombreMateria => $itemsMateria) {
                    if ($itemsMateria->count() >= 2) {
                        $crono = $itemsMateria->reverse()->values();
                        $anterior = (int) $crono->first()['porcentaje'];
                        $ultimo = (int) $crono->last()['porcentaje'];
                        $diff = $ultimo - $anterior;
                        $estilo = $paleta[($iMat + count($mejoras)) % count($paleta)];

                        $mejoras->push([
                            'nombre' => $nombreMateria,
                            'icono' => $estilo['icono'],
                            'bg_icono' => $estilo['bg'],
                            'porcentaje' => $ultimo,
                            'comparativa' => $anterior . '% → ' . $ultimo . '% (' . ($diff >= 0 ? '+' : '') . $diff . ' pts)',
                            'etiqueta' => $diff >= 0 ? '¡Buen avance!' : 'Por practicar',
                            'color_etiqueta' => $diff >= 0 ? '#059669' : '#D97706',
                        ]);
                    }
                }
            }

            // 5. Insignias obtenidas desde `estudiante_insignia` + `insignia`
            if (Schema::hasTable('estudiante_insignia') && Schema::hasTable('insignia')) {
                $colEstIns = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('estudiante_insignia', $c));
                $colIns = collect(['id_insignia', 'insignia_id'])
                    ->first(fn ($c) => Schema::hasColumn('estudiante_insignia', $c));
                $pkIns = Schema::hasColumn('insignia', 'id_insignia') ? 'id_insignia' : 'id';

                if ($colEstIns && $colIns) {
                    $filasIns = DB::table('estudiante_insignia as ei')
                        ->join('insignia as i', "ei.$colIns", '=', "i.$pkIns")
                        ->where("ei.$colEstIns", $idEstudiante)
                        ->select('i.*')
                        ->get();

                    $coloresIns = [
                        ['bg' => '#FEF3C7', 'border' => '#F59E0B', 'emoji' => '🏆'],
                        ['bg' => '#D1FAE5', 'border' => '#10B981', 'emoji' => '🚀'],
                        ['bg' => '#EDE9FE', 'border' => '#8B5CF6', 'emoji' => '📖'],
                    ];

                    foreach ($filasIns as $idx => $ins) {
                        $c = $coloresIns[$idx % count($coloresIns)];
                        $insignias->push([
                            'titulo' => (string) ($ins->nombre ?? $ins->titulo ?? ('Insignia #' . ($idx + 1))),
                            'emoji' => (string) ($ins->icono ?? $ins->emoji ?? $c['emoji']),
                            'bg' => $c['bg'],
                            'border' => $c['border'],
                        ]);
                    }
                }
            }
        }

        $metaNivel = 300;
        $nivel = $puntosTotales > 0 ? max(1, intdiv($puntosTotales, 60) + 1) : 1;
        $puntosEnNivel = $puntosTotales % $metaNivel;
        $puntosParaSiguiente = $puntosEnNivel === 0 && $puntosTotales > 0
            ? 0
            : ($metaNivel - $puntosEnNivel);
        $progresoBarraNivel = min(100, (int) round(($puntosEnNivel / $metaNivel) * 100));

        $aventuraHoy = '0%';
        if ($idEstudiante && Schema::hasTable('progreso')) {
            $colEstProg = collect(['id_estudiante', 'estudiante_id'])
                ->first(fn ($c) => Schema::hasColumn('progreso', $c));
            if ($colEstProg) {
                $prog = DB::table('progreso')->where($colEstProg, $idEstudiante)->first();
                if ($prog && isset($prog->porcentaje)) {
                    $aventuraHoy = min(100, max(0, (int) $prog->porcentaje)) . '%';
                } elseif ($actividadesHechas->isNotEmpty()) {
                    $aventuraHoy = min(100, (int) round($actividadesHechas->avg('porcentaje'))) . '%';
                }
            }
        } elseif ($actividadesHechas->isNotEmpty()) {
            $aventuraHoy = min(100, (int) round($actividadesHechas->avg('porcentaje'))) . '%';
        }

        return [
            'nombreEstudiante' => $nombre,
            'nivel' => $nivel,
            'tituloNivel' => $puntosTotales > 0 ? 'Explorador en marcha' : 'Inicio de aventura',
            'aventuraHoy' => $aventuraHoy,
            'puntosTotales' => $puntosTotales,
            'metaNivel' => $metaNivel,
            'puntosParaSiguiente' => $puntosParaSiguiente,
            'progresoBarraNivel' => $progresoBarraNivel,
            'insigniasObtenidas' => $insignias->count(),
            'materias' => $materias,
            'mejoras' => $mejoras,
            'insignias' => $insignias,
            'actividadesHechas' => $actividadesHechas,
            'historialPuntaje' => $historialPuntaje,
        ];
    }

    public function with(): array
    {
        $user = auth()->user();

        return array_merge(
            ['usuario' => $user],
            $this->construirDatosLogros($user)
        );
    }
}; ?>

<div class="logros-page" @click.outside="$wire.set('menuAbierto', false)">
    <style>
        .logros-page {
            min-height: 100vh;
            background: #FFFDF7;
            color: #1E293B;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .logros-navbar {
            background: #FFFFFF;
            border-bottom: 1px solid #F1F5F9;
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
        }
        .logros-brand {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }
        .logros-brand img {
            height: 36px;
            object-fit: contain;
        }
        .logros-header-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .logros-nav {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex-wrap: wrap;
        }
        .logros-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.48rem 0.9rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.88rem;
            color: #334155;
            background: transparent;
        }
        .logros-nav-link.active {
            color: #0F172A;
            background: #FDE047;
            border: 1.5px solid #F59E0B;
            font-weight: 800;
        }
        .logros-user-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            background: #FEF9C3;
            border: 1.5px solid #FACC15;
            font-weight: 800;
            font-size: 0.86rem;
            color: #1E293B;
            cursor: pointer;
        }
        .logros-user-pill img {
            width: 26px;
            height: 26px;
            border-radius: 999px;
            object-fit: cover;
        }
        .logros-main {
            max-width: 1160px;
            margin: 0 auto;
            padding: 1.4rem 1.25rem 2.5rem;
        }
        .logros-banner {
            background: linear-gradient(90deg, #F59E0B 0%, #FBBF24 55%, #F97316 100%);
            border-radius: 20px;
            padding: 1.3rem 1.6rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 6px 0 #D97706;
            margin-bottom: 1.25rem;
        }
        .logros-banner h1 {
            margin: 0;
            font-size: 1.85rem;
            font-weight: 900;
            color: #1E1B4B;
            line-height: 1.15;
        }
        .logros-banner p {
            margin: 0.35rem 0 0;
            font-size: 0.95rem;
            font-weight: 700;
            color: #1E293B;
        }
        .logros-banner img {
            width: 64px;
            height: 64px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .logros-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
            gap: 1.1rem;
            margin-bottom: 1.25rem;
        }
        .logros-kpi-nivel,
        .logros-kpi-puntos {
            background: #FFFBEB;
            border: 2px solid #FACC15;
            border-radius: 18px;
            padding: 1rem 1.15rem;
        }
        .logros-kpi-nivel {
            display: flex;
            align-items: center;
            gap: 0.95rem;
        }
        .logros-nivel-box {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: #FACC15;
            color: #1E293B;
            font-size: 1.5rem;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .logros-kpi-title {
            font-weight: 900;
            font-size: 1.05rem;
            color: #0F172A;
        }
        .logros-kpi-sub {
            font-size: 0.84rem;
            color: #475569;
            font-weight: 600;
        }
        .logros-kpi-accent {
            font-size: 0.8rem;
            color: #0F172A;
            font-weight: 800;
            margin-top: 0.2rem;
        }
        .logros-puntos-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.55rem;
        }
        .logros-puntos-meta {
            font-size: 0.82rem;
            font-weight: 800;
            color: #475569;
        }
        .logros-kpi-insignias {
            background: #F5F3FF;
            border: 2px solid #C4B5FD;
            border-radius: 18px;
            padding: 1rem 1.15rem;
            display: flex;
            align-items: center;
            gap: 0.95rem;
        }
        .logros-insignias-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: #EDE9FE;
            border: 1.5px solid #A78BFA;
            color: #6D28D9;
            font-size: 1.45rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .logros-bar-track {
            height: 9px;
            background: #E2E8F0;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 0.35rem;
        }
        .logros-bar-track--lg {
            height: 10px;
            margin-bottom: 0.55rem;
        }
        .logros-bar-fill {
            height: 100%;
            background: #10B981;
            border-radius: 999px;
        }
        .logros-two-col {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 1.15rem;
            align-items: start;
            margin-bottom: 1.25rem;
        }
        .logros-stack {
            display: flex;
            flex-direction: column;
            gap: 1.15rem;
        }
        .logros-card {
            background: #FFFFFF;
            border: 2px solid #FB923C;
            border-radius: 20px;
            padding: 1.15rem 1.25rem;
        }
        .logros-card--amber {
            border-color: #FBBF24;
        }
        .logros-card h2 {
            margin: 0;
            font-size: 1.12rem;
            font-weight: 900;
            color: #0F172A;
        }
        .logros-card-desc {
            margin: 0.2rem 0 0.9rem;
            font-size: 0.82rem;
            color: #64748B;
            font-weight: 600;
        }
        .logros-empty-state {
            background: #F8FAFC;
            border: 1.5px dashed #CBD5E1;
            border-radius: 14px;
            padding: 0.9rem 1rem;
            font-size: 0.84rem;
            font-weight: 700;
            color: #64748B;
            text-align: center;
        }
        .logros-items-list {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .logros-row-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.35rem;
        }
        .logros-row-label {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            font-weight: 800;
            font-size: 0.9rem;
        }
        .logros-subject-badge {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 900;
            flex-shrink: 0;
        }
        .logros-row-pct {
            font-weight: 900;
            font-size: 0.9rem;
            color: #0F172A;
        }
        .logros-row-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.78rem;
        }
        .logros-row-detail {
            color: #64748B;
            font-weight: 600;
        }
        .logros-row-status {
            font-weight: 800;
        }
        .logros-coleccion-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.9rem;
            flex-wrap: wrap;
        }
        .logros-coleccion-pill {
            background: #EFF6FF;
            color: #1D4ED8;
            padding: 0.25rem 0.7rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 800;
        }
        .logros-badges-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.65rem;
        }
        .logros-badge-card {
            border-radius: 16px;
            padding: 0.85rem 0.5rem;
            text-align: center;
        }
        .logros-badge-emoji {
            font-size: 1.75rem;
            line-height: 1.2;
            margin-bottom: 0.35rem;
        }
        .logros-badge-name {
            font-size: 0.8rem;
            font-weight: 900;
            color: #0F172A;
        }
        .logros-practice-copy {
            margin: 0.35rem 0 1rem;
            font-size: 0.84rem;
            color: #475569;
            font-weight: 600;
            line-height: 1.45;
        }
        .logros-btn-group {
            display: flex;
            gap: 0.65rem;
            flex-wrap: wrap;
        }
        .logros-btn-primary,
        .logros-btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            color: #FFFFFF;
            text-decoration: none;
            font-weight: 800;
            font-size: 0.85rem;
            padding: 0.6rem 1rem;
            border-radius: 12px;
        }
        .logros-btn-primary {
            background: #1D4ED8;
        }
        .logros-btn-secondary {
            background: #1E40AF;
        }
        .logros-list-stack {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
            margin-top: 0.85rem;
        }
        .logros-activity-item {
            background: #FFFDF7;
            border: 1.5px solid #FDE68A;
            border-radius: 14px;
            padding: 0.75rem 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .logros-history-item {
            background: #F8FAFC;
            border: 1.5px solid #E2E8F0;
            border-radius: 14px;
            padding: 0.75rem 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .logros-item-title {
            font-weight: 900;
            font-size: 0.9rem;
            color: #0F172A;
        }
        .logros-item-sub {
            font-size: 0.78rem;
            color: #64748B;
            font-weight: 600;
        }
        .logros-item-right {
            text-align: right;
            flex-shrink: 0;
        }
        .logros-pts-positive {
            font-weight: 900;
            font-size: 0.88rem;
            color: #059669;
        }
        .logros-item-pct {
            font-size: 0.75rem;
            font-weight: 800;
            color: #475569;
        }
        .logros-delta-chip {
            background: #DCFCE7;
            color: #166534;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 900;
            display: inline-block;
        }
        .logros-total-sub {
            font-size: 0.74rem;
            color: #475569;
            font-weight: 800;
            margin-top: 0.2rem;
        }
        .logros-footer {
            margin-top: 1.3rem;
            font-size: 0.78rem;
            color: #64748B;
            font-weight: 600;
        }
    </style>

    <!-- BARRA DE NAVEGACIÓN SUPERIOR UNIFICADA -->
    <header class="logros-navbar">
        <a href="{{ route('estudiante.dashboard') }}" wire:navigate class="logros-brand" aria-label="EduGames Kids inicio">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids">
        </a>

        <div class="logros-header-right">
            <nav class="logros-nav" aria-label="Navegación principal">
                <a href="{{ route('estudiante.dashboard') }}" wire:navigate class="logros-nav-link">
                    <img src="{{ asset('assets/img/CasaDash.png') }}" alt="Inicio" style="width:18px;height:18px;object-fit:contain;">
                    <span>Inicio</span>
                </a>

                <a href="{{ route('estudiante.actividades') }}" wire:navigate class="logros-nav-link">
                    <img src="{{ asset('assets/img/ActividadesDash.png') }}" alt="Actividades" style="width:18px;height:18px;object-fit:contain;">
                    <span>Actividades</span>
                </a>

                <a href="{{ route('estudiante.logros') }}" wire:navigate class="logros-nav-link active">
                    <img src="{{ asset('assets/img/Trofeo.png') }}" alt="Mis logros" style="width:18px;height:18px;object-fit:contain;">
                    <span>Mis logros</span>
                </a>
            </nav>

            <div style="position:relative;">
                <button type="button" wire:click="toggleMenu" class="logros-user-pill">
                    <img
                        src="{{ function_exists('edugames_avatar_url') ? edugames_avatar_url($usuario) : asset('assets/img/edm.png') }}"
                        alt="Avatar de {{ $nombreEstudiante }}"
                    >
                    <span>{{ $nombreEstudiante }}</span>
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

    <main class="logros-main">
        <!-- BANNER PRINCIPAL -->
        <section class="logros-banner">
            <div>
                <h1>Mis logros</h1>
                <p>¡Mira cuánto has aprendido, {{ $nombreEstudiante }}! Cada intento cuenta en tu aventura.</p>
            </div>
            <img src="{{ asset('assets/img/Trofeo.png') }}" alt="Trofeo">
        </section>

        <!-- FILA SUPERIOR: 3 TARJETAS KPI -->
        <section class="logros-kpi-grid">
            <div class="logros-kpi-nivel">
                <div class="logros-nivel-box">{{ $nivel }}</div>
                <div>
                    <div class="logros-kpi-title">Nivel {{ $nivel }}</div>
                    <div class="logros-kpi-sub">{{ $tituloNivel }}</div>
                    <div class="logros-kpi-accent">Tu aventura de hoy: {{ $aventuraHoy }}</div>
                </div>
            </div>

            <div class="logros-kpi-puntos">
                <div class="logros-puntos-header">
                    <span class="logros-kpi-title">⭐ {{ $puntosTotales }} puntos</span>
                    <span class="logros-puntos-meta">{{ $puntosTotales }} / {{ $metaNivel }}</span>
                </div>
                <div class="logros-bar-track logros-bar-track--lg">
                    <div class="logros-bar-fill" style="width: {{ $progresoBarraNivel }}%;"></div>
                </div>
                <div class="logros-kpi-accent">
                    ¡Solo faltan {{ $puntosParaSiguiente }} puntos para el nivel {{ $nivel + 1 }}!
                </div>
            </div>

            <div class="logros-kpi-insignias">
                <div class="logros-insignias-icon">🏅</div>
                <div>
                    <div class="logros-kpi-title">{{ $insigniasObtenidas }} insignias</div>
                    <div class="logros-kpi-sub">obtenidas</div>
                </div>
            </div>
        </section>

        <!-- CUERPO PRINCIPAL -->
        <section class="logros-two-col">
            <div class="logros-stack">
                <div class="logros-card">
                    <h2>Tu avance por materia</h2>
                    <p class="logros-card-desc">Aciertos en la última actividad de cada materia.</p>

                    @if ($materias->isEmpty())
                        <div class="logros-empty-state">Aún no has completado actividades por materia.</div>
                    @else
                        <div class="logros-items-list">
                            @foreach ($materias as $m)
                                <div>
                                    <div class="logros-row-top">
                                        <div class="logros-row-label">
                                            <span class="logros-subject-badge" style="background: {{ $m['bg_icono'] }};">
                                                {{ $m['icono'] }}
                                            </span>
                                            <span>{{ $m['nombre'] }}</span>
                                        </div>
                                        <span class="logros-row-pct">{{ $m['porcentaje'] }}%</span>
                                    </div>

                                    <div class="logros-bar-track">
                                        <div class="logros-bar-fill" style="width: {{ $m['porcentaje'] }}%;"></div>
                                    </div>

                                    <div class="logros-row-meta">
                                        <span class="logros-row-detail">{{ $m['resumen'] }}</span>
                                        <span class="logros-row-status" style="color: {{ $m['color_etiqueta'] }};">{{ $m['etiqueta'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="logros-card">
                    <h2>Así estás mejorando</h2>
                    <p class="logros-card-desc">Tus aciertos: intento anterior → último intento.</p>

                    @if ($mejoras->isEmpty())
                        <div class="logros-empty-state">Aún no tienes intentos comparables para mostrar mejora.</div>
                    @else
                        <div class="logros-items-list">
                            @foreach ($mejoras as $mj)
                                <div>
                                    <div class="logros-row-top">
                                        <div class="logros-row-label">
                                            <span class="logros-subject-badge" style="background: {{ $mj['bg_icono'] }};">
                                                {{ $mj['icono'] }}
                                            </span>
                                            <span>{{ $mj['nombre'] }}</span>
                                        </div>
                                        <span class="logros-row-pct">{{ $mj['porcentaje'] }}%</span>
                                    </div>

                                    <div class="logros-bar-track">
                                        <div class="logros-bar-fill" style="width: {{ $mj['porcentaje'] }}%;"></div>
                                    </div>

                                    <div class="logros-row-meta">
                                        <span class="logros-row-detail">{{ $mj['comparativa'] }}</span>
                                        <span class="logros-row-status" style="color: {{ $mj['color_etiqueta'] }};">{{ $mj['etiqueta'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="logros-stack">
                <div class="logros-card">
                    <div class="logros-coleccion-header">
                        <h2>Mi colección</h2>
                        <span class="logros-coleccion-pill">{{ $insigniasObtenidas }} insignias obtenidas</span>
                    </div>

                    @if ($insignias->isEmpty())
                        <div class="logros-empty-state">Aún no has desbloqueado insignias.</div>
                    @else
                        <div class="logros-badges-grid">
                            @foreach ($insignias as $ins)
                                <div class="logros-badge-card" style="background: {{ $ins['bg'] }}; border: 1.5px solid {{ $ins['border'] }};">
                                    <div class="logros-badge-emoji">{{ $ins['emoji'] }}</div>
                                    <div class="logros-badge-name">{{ $ins['titulo'] }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="logros-card">
                    <h2>Un poquito de práctica, un gran paso</h2>
                    <p class="logros-practice-copy">
                        Elige una actividad disponible y suma tus primeros puntos.
                    </p>

                    <div class="logros-btn-group">
                        <a href="{{ route('estudiante.actividades') }}" wire:navigate class="logros-btn-primary">
                            <span>→</span>
                            <span>Seguir practicando</span>
                        </a>
                        <a href="{{ route('estudiante.actividades') }}" wire:navigate class="logros-btn-secondary">
                            <span>Ver actividades</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- ACTIVIDADES YA HECHAS + HISTORIAL DE PUNTAJE -->
        <section class="logros-two-col">
            <div class="logros-card logros-card--amber">
                <h2>✅ Actividades ya hechas</h2>

                @if ($actividadesHechas->isEmpty())
                    <div class="logros-empty-state" style="margin-top:0.85rem;">
                        Aún no has realizado ninguna actividad.
                    </div>
                @else
                    <div class="logros-list-stack">
                        @foreach ($actividadesHechas as $act)
                            <div class="logros-activity-item">
                                <div>
                                    <div class="logros-item-title">{{ $act['titulo'] }}</div>
                                    <div class="logros-item-sub">
                                        {{ $act['materia'] }}{{ $act['fecha'] !== '' ? ' · ' . $act['fecha'] : '' }}
                                    </div>
                                </div>
                                <div class="logros-item-right">
                                    <div class="logros-pts-positive">{{ $act['puntaje'] }} pts</div>
                                    <div class="logros-item-pct">{{ $act['porcentaje'] }}% · {{ $act['estado'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="logros-card logros-card--amber">
                <h2>📊 Historial de puntaje</h2>

                @if ($historialPuntaje->isEmpty())
                    <div class="logros-empty-state" style="margin-top:0.85rem;">
                        Todavía no hay movimientos de puntaje registrados.
                    </div>
                @else
                    <div class="logros-list-stack">
                        @foreach ($historialPuntaje as $h)
                            <div class="logros-history-item">
                                <div>
                                    <div class="logros-item-title">{{ $h['actividad'] }}</div>
                                    <div class="logros-item-sub">
                                        {{ $h['detalle'] }}{{ $h['fecha'] !== '' ? ' · ' . $h['fecha'] : '' }}
                                    </div>
                                </div>
                                <div class="logros-item-right">
                                    <span class="logros-delta-chip">{{ $h['cambio'] }}</span>
                                    <div class="logros-total-sub">Total: {{ $h['puntaje_final'] }} pts</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <footer class="logros-footer">
            <div>Jugar. Descubrir. Aprender.</div>
        </footer>
    </main>
</div>