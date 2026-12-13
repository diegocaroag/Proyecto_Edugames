<?php

use App\Models\Acudiente;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;
    public string $pestana = 'hijo'; // 'hijo' | 'resultados' | 'acompanamiento'
    public ?int $estudianteConectadoId = null;

    public string $identificadorEstudiante = '';
    public ?string $mensajeConexion = null;
    public bool $errorConexion = false;

    public string $metaPractica = '15 minutos al día';
    public string $recordatorioHorario = 'Lunes a viernes · 5:00 p. m.';
    public bool $recordatorioActivo = true;
    public ?string $mensajeGuardado = null;

    public function mount(): void
    {
        $estudiantes = $this->obtenerEstudiantesConectados(Auth::user());
        if ($estudiantes->isNotEmpty() && ! $this->estudianteConectadoId) {
            $this->estudianteConectadoId = (int) $estudiantes->first()['id'];
        }
        $this->cargarAcompanamiento();
    }

    public function seleccionarEstudiante(int $idEstudiante): void
    {
        $this->estudianteConectadoId = $idEstudiante;
        $this->mensajeGuardado = null;
        $this->mensajeConexion = null;
        $this->cargarAcompanamiento();
    }

    public function cambiarPestana(string $pestana): void
    {
        if (in_array($pestana, ['hijo', 'resultados', 'acompanamiento'], true)) {
            $this->pestana = $pestana;
            $this->mensajeGuardado = null;
            $this->mensajeConexion = null;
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

    private function resolverAvatarUrl($user): string
    {
        $mapaAvatares = [
            'gato' => 'FtGato.png',
            'oso' => 'FtOso.png',
            'conejo' => 'FtConejo.png',
            'panda' => 'FtOsoPanda.png',
            'zorro' => 'FtZorro.png',
            'leon' => 'FtLeon.png',
        ];

        $defaultUrl = asset('assets/img/FtGato.png');
        if (! $user) {
            return $defaultUrl;
        }

        $clave = 'edugames_avatar_' . $user->getKey();
        $guardado = Cache::get($clave) ?? session($clave);

        if (is_array($guardado)) {
            $modo = $guardado['modo'] ?? 'avatar';
            if ($modo === 'foto') {
                $ruta = $guardado['foto_ruta'] ?? null;
                $url = $guardado['foto_url'] ?? null;

                if ($ruta) {
                    $limpia = ltrim((string) $ruta, '/');
                    if (str_starts_with($limpia, 'storage/')) {
                        $limpia = substr($limpia, strlen('storage/'));
                    }
                    return Storage::disk('public')->url($limpia);
                }

                if ($url) {
                    return (string) $url;
                }
            }

            $keyAvatar = (string) ($guardado['avatar'] ?? 'gato');
            if (isset($mapaAvatares[$keyAvatar])) {
                return asset('assets/img/' . $mapaAvatares[$keyAvatar]);
            }
        }

        foreach (['avatar', 'foto_perfil', 'foto'] as $col) {
            if (! empty($user->{$col})) {
                $val = (string) $user->{$col};
                if (isset($mapaAvatares[$val])) {
                    return asset('assets/img/' . $mapaAvatares[$val]);
                }
                if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
                    return $val;
                }
                $limpia = ltrim($val, '/');
                if (str_starts_with($limpia, 'storage/')) {
                    $limpia = substr($limpia, strlen('storage/'));
                }
                return Storage::disk('public')->url($limpia);
            }
        }

        return $defaultUrl;
    }

    private function resolverModeloAcudiente($user, bool $crearSiNoExiste = false): ?Acudiente
    {
        if (! $user || ! Schema::hasTable('acudiente')) {
            return null;
        }

        $idUsuario = (int) ($user->id_usuario ?? $user->id ?? 0);
        $idPersona = (int) ($user->id_persona ?? $user->persona_id ?? 0);

        $colUserAcu = collect(['id_usuario', 'usuario_id', 'user_id'])
            ->first(fn ($c) => Schema::hasColumn('acudiente', $c));
        $colPersonaAcu = collect(['id_persona', 'persona_id'])
            ->first(fn ($c) => Schema::hasColumn('acudiente', $c));

        $query = Acudiente::query();
        $tieneFiltro = false;

        if ($colUserAcu && $idUsuario > 0) {
            $query->where($colUserAcu, $idUsuario);
            $tieneFiltro = true;
        }

        if ($colPersonaAcu && $idPersona > 0) {
            if ($tieneFiltro) {
                $query->orWhere($colPersonaAcu, $idPersona);
            } else {
                $query->where($colPersonaAcu, $idPersona);
                $tieneFiltro = true;
            }
        }

        if ($tieneFiltro) {
            $existente = $query->first();
            if ($existente) {
                return $existente;
            }
        }

        if (! $crearSiNoExiste) {
            return null;
        }

        $datos = [];
        if ($colUserAcu && $idUsuario > 0) {
            $datos[$colUserAcu] = $idUsuario;
        }
        if ($colPersonaAcu && $idPersona > 0) {
            $datos[$colPersonaAcu] = $idPersona;
        }
        if (Schema::hasColumn('acudiente', 'parentesco')) {
            $datos['parentesco'] = 'Acudiente';
        }
        if (Schema::hasColumn('acudiente', 'estado')) {
            $datos['estado'] = Schema::getColumnType('acudiente', 'estado') === 'string' ? 'ACTIVO' : 1;
        }
        if (Schema::hasColumn('acudiente', 'created_at')) {
            $datos['created_at'] = now();
        }
        if (Schema::hasColumn('acudiente', 'updated_at')) {
            $datos['updated_at'] = now();
        }

        try {
            if (! empty($datos)) {
                $idInsertado = DB::table('acudiente')->insertGetId($datos);
                if ($idInsertado) {
                    $modelo = Acudiente::find($idInsertado);
                    if ($modelo) {
                        return $modelo;
                    }
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return $tieneFiltro ? $query->first() : null;
    }

    private function obtenerNombreEstudiantePorId(int $idEstudiante): string
    {
        $nombre = 'Estudiante #' . $idEstudiante;

        if (! Schema::hasTable('estudiante')) {
            return $nombre;
        }

        $pkEst = Schema::hasColumn('estudiante', 'id_estudiante')
            ? 'id_estudiante'
            : (Schema::hasColumn('estudiante', 'codigo_estudiante') ? 'codigo_estudiante' : 'id');

        $estFila = DB::table('estudiante')->where($pkEst, $idEstudiante)->first();
        if (! $estFila) {
            return $nombre;
        }

        $idPerEst = (int) ($estFila->id_persona ?? $estFila->persona_id ?? 0);
        if ($idPerEst > 0 && Schema::hasTable('persona')) {
            $pkPer = Schema::hasColumn('persona', 'id_persona') ? 'id_persona' : 'id';
            $per = DB::table('persona')->where($pkPer, $idPerEst)->first();
            if ($per) {
                $nombre = trim((string) ($per->nombres ?? '') . ' ' . (string) ($per->apellidos ?? ''));
                if ($nombre === '') {
                    $nombre = (string) ($per->nombre ?? ('Estudiante #' . $idEstudiante));
                }
            }
        }

        if ($nombre === 'Estudiante #' . $idEstudiante && $idPerEst > 0 && Schema::hasTable('usuario')) {
            $colPerUsr = collect(['id_persona', 'persona_id'])
                ->first(fn ($c) => Schema::hasColumn('usuario', $c));
            if ($colPerUsr) {
                $usrEst = DB::table('usuario')->where($colPerUsr, $idPerEst)->first();
                if ($usrEst) {
                    $nombre = (string) ($usrEst->nombre_usuario ?? $usrEst->name ?? $nombre);
                }
            }
        }

        return $nombre;
    }

    private function asegurarEstudianteEnTabla(?int $idPersona, ?int $idEstudianteExistente = null): ?int
    {
        if (! Schema::hasTable('estudiante')) {
            return null;
        }

        $pkEst = Schema::hasColumn('estudiante', 'id_estudiante')
            ? 'id_estudiante'
            : (Schema::hasColumn('estudiante', 'codigo_estudiante') ? 'codigo_estudiante' : 'id');
        $colPerEst = collect(['id_persona', 'persona_id'])
            ->first(fn ($c) => Schema::hasColumn('estudiante', $c));

        if ($idEstudianteExistente) {
            $fila = DB::table('estudiante')->where($pkEst, $idEstudianteExistente)->first();
            if ($fila) {
                return (int) $fila->{$pkEst};
            }
        }

        if ($idPersona && $colPerEst) {
            $fila = DB::table('estudiante')->where($colPerEst, $idPersona)->first();
            if ($fila) {
                return (int) $fila->{$pkEst};
            }

            $datos = [$colPerEst => $idPersona];

            if (Schema::hasColumn('estudiante', 'codigo_curso')) {
                $primerCurso = Schema::hasTable('curso')
                    ? DB::table('curso')->value(Schema::hasColumn('curso', 'codigo_curso') ? 'codigo_curso' : 'id')
                    : null;
                $datos['codigo_curso'] = $primerCurso ?: 1;
            }

            if (Schema::hasColumn('estudiante', 'estado')) {
                $datos['estado'] = 'ACTIVO';
            }

            if (Schema::hasColumn('estudiante', 'created_at')) {
                $datos['created_at'] = now();
            }

            if (Schema::hasColumn('estudiante', 'updated_at')) {
                $datos['updated_at'] = now();
            }

            try {
                $nuevoId = DB::table('estudiante')->insertGetId($datos);
                if ($nuevoId) {
                    return (int) $nuevoId;
                }
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    private function buscarOConectarIdEstudiante(string $valor): ?int
    {
        if (! Schema::hasTable('estudiante')) {
            return null;
        }

        $pkEst = Schema::hasColumn('estudiante', 'id_estudiante')
            ? 'id_estudiante'
            : (Schema::hasColumn('estudiante', 'codigo_estudiante') ? 'codigo_estudiante' : 'id');

        $idPersonaEncontrado = null;

        if (Schema::hasTable('usuario')) {
            $colNom = Schema::hasColumn('usuario', 'nombre_usuario') ? 'nombre_usuario' : 'name';
            $colPerUsr = collect(['id_persona', 'persona_id'])
                ->first(fn ($c) => Schema::hasColumn('usuario', $c));

            $usr = DB::table('usuario')->where($colNom, $valor)->first();
            if ($usr && $colPerUsr && ! empty($usr->{$colPerUsr})) {
                $idPersonaEncontrado = (int) $usr->{$colPerUsr};
            }
        }

        if (! $idPersonaEncontrado && Schema::hasTable('persona')) {
            $pkPer = Schema::hasColumn('persona', 'id_persona') ? 'id_persona' : 'id';
            $colsPersona = collect(['num_documento', 'correo', 'email'])
                ->filter(fn ($c) => Schema::hasColumn('persona', $c))
                ->values();

            if ($colsPersona->isNotEmpty()) {
                $per = DB::table('persona')->where(function ($q) use ($colsPersona, $valor) {
                    foreach ($colsPersona as $idx => $col) {
                        if ($idx === 0) {
                            $q->where($col, $valor);
                        } else {
                            $q->orWhere($col, $valor);
                        }
                    }
                })->first();

                if ($per) {
                    $idPersonaEncontrado = (int) $per->{$pkPer};
                }
            }
        }

        if ($idPersonaEncontrado) {
            return $this->asegurarEstudianteEnTabla($idPersonaEncontrado);
        }

        if (ctype_digit($valor)) {
            $filaEst = DB::table('estudiante')->where($pkEst, (int) $valor)->first();
            if ($filaEst) {
                return (int) $filaEst->{$pkEst};
            }
        }

        return null;
    }

    private function obtenerEstudiantesConectados($user)
    {
        $acudiente = $this->resolverModeloAcudiente($user);
        if (! $acudiente || ! Schema::hasTable('acudiente_estudiante')) {
            return collect();
        }

        $idAcudiente = (int) ($acudiente->getKey() ?? 0);
        $colAcuPiv = collect(['id_acudiente', 'codigo_acudiente', 'acudiente_id'])
            ->first(fn ($c) => Schema::hasColumn('acudiente_estudiante', $c));
        $colEstPiv = collect(['id_estudiante', 'codigo_estudiante', 'estudiante_id'])
            ->first(fn ($c) => Schema::hasColumn('acudiente_estudiante', $c));

        if (! $idAcudiente || ! $colAcuPiv || ! $colEstPiv) {
            return collect();
        }

        $ids = DB::table('acudiente_estudiante')
            ->where($colAcuPiv, $idAcudiente)
            ->pluck($colEstPiv)
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values();

        return $ids->map(fn (int $id) => [
            'id' => $id,
            'nombre' => $this->obtenerNombreEstudiantePorId($id),
        ]);
    }

    public function conectarEstudiante(): void
    {
        $this->mensajeConexion = null;
        $this->errorConexion = false;

        $valor = trim($this->identificadorEstudiante);
        if ($valor === '') {
            $this->errorConexion = true;
            $this->mensajeConexion = 'Escribe el T.I. (num_documento), usuario o correo del estudiante.';

            return;
        }

        if (! Schema::hasTable('acudiente_estudiante') || ! Schema::hasTable('estudiante')) {
            $this->errorConexion = true;
            $this->mensajeConexion = 'Faltan las tablas acudiente_estudiante o estudiante en la base de datos.';

            return;
        }

        $acudiente = $this->resolverModeloAcudiente(Auth::user(), true);
        $idAcudiente = (int) ($acudiente?->getKey() ?? 0);

        if (! $idAcudiente) {
            $this->errorConexion = true;
            $this->mensajeConexion = 'No se pudo identificar o crear el registro de acudiente para tu usuario.';

            return;
        }

        $idEstudianteEncontrado = $this->buscarOConectarIdEstudiante($valor);

        if (! $idEstudianteEncontrado) {
            $this->errorConexion = true;
            $this->mensajeConexion = 'No se encontró ningún estudiante con "' . $valor . '".';

            return;
        }

        $colAcuPiv = collect(['id_acudiente', 'codigo_acudiente', 'acudiente_id'])
            ->first(fn ($c) => Schema::hasColumn('acudiente_estudiante', $c));
        $colEstPiv = collect(['id_estudiante', 'codigo_estudiante', 'estudiante_id'])
            ->first(fn ($c) => Schema::hasColumn('acudiente_estudiante', $c));

        if (! $colAcuPiv || ! $colEstPiv) {
            $this->errorConexion = true;
            $this->mensajeConexion = 'Revisa las columnas de acudiente_estudiante.';

            return;
        }

        $yaExiste = DB::table('acudiente_estudiante')
            ->where($colAcuPiv, $idAcudiente)
            ->where($colEstPiv, $idEstudianteEncontrado)
            ->exists();

        if (! $yaExiste) {
            $datosInsert = [
                $colAcuPiv => $idAcudiente,
                $colEstPiv => $idEstudianteEncontrado,
            ];
            if (Schema::hasColumn('acudiente_estudiante', 'created_at')) {
                $datosInsert['created_at'] = now();
            }
            if (Schema::hasColumn('acudiente_estudiante', 'updated_at')) {
                $datosInsert['updated_at'] = now();
            }
            DB::table('acudiente_estudiante')->insert($datosInsert);
        }

        $this->estudianteConectadoId = $idEstudianteEncontrado;
        $this->identificadorEstudiante = '';
        $this->errorConexion = false;
        $this->mensajeConexion = 'Unión realizada en acudiente_estudiante. Mostrando datos de ambos.';
        $this->cargarAcompanamiento();
    }

    private function claveCacheAcompanamiento(?int $idAcudiente, ?int $idEstudiante): string
    {
        return 'edugames_acompanamiento_' . ($idAcudiente ?? 0) . '_' . ($idEstudiante ?? 0);
    }

    private function cargarAcompanamiento(): void
    {
        $acudiente = $this->resolverModeloAcudiente(Auth::user());
        $idAcudiente = (int) ($acudiente?->getKey() ?? 0);
        $guardado = Cache::get($this->claveCacheAcompanamiento($idAcudiente ?: null, $this->estudianteConectadoId));

        if (is_array($guardado)) {
            $this->metaPractica = (string) ($guardado['meta_practica'] ?? $this->metaPractica);
            $this->recordatorioHorario = (string) ($guardado['recordatorio_horario'] ?? $this->recordatorioHorario);
            $this->recordatorioActivo = (bool) ($guardado['recordatorio_activo'] ?? $this->recordatorioActivo);
        }
    }

    public function guardarAcompanamiento(): void
    {
        $acudiente = $this->resolverModeloAcudiente(Auth::user());
        $idAcudiente = (int) ($acudiente?->getKey() ?? 0);

        Cache::put($this->claveCacheAcompanamiento($idAcudiente ?: null, $this->estudianteConectadoId), [
            'meta_practica' => $this->metaPractica,
            'recordatorio_horario' => $this->recordatorioHorario,
            'recordatorio_activo' => $this->recordatorioActivo,
        ], now()->addDays(90));

        $this->mensajeGuardado = 'Acompañamiento guardado.';
    }

    private function construirDatosUnion($user): array
    {
        $nombreAcudiente = $user?->nombre_usuario ?? $user?->name ?? 'Acudiente';
        $avatarAcudienteUrl = $this->resolverAvatarUrl($user);
        $estudiantesConectados = $this->obtenerEstudiantesConectados($user);

        $idEstudiante = $this->estudianteConectadoId;
        if (! $idEstudiante && $estudiantesConectados->isNotEmpty()) {
            $idEstudiante = (int) $estudiantesConectados->first()['id'];
        }

        $nombreEstudiante = $idEstudiante
            ? $this->obtenerNombreEstudiantePorId((int) $idEstudiante)
            : 'Sin estudiante unido';

        $resultadosActividades = collect();
        $porMateria = collect();
        $insignias = collect();
        $puntosTotales = 0;
        $porcentajeAventura = 0;
        $totalBien = 0;
        $totalMal = 0;

        if ($idEstudiante) {
            if (Schema::hasTable('calificacion')) {
                $colEstCal = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('calificacion', $c));

                if ($colEstCal) {
                    $queryCal = DB::table('calificacion')->where($colEstCal, $idEstudiante);

                    $colActCal = collect(['codigo_actividad', 'id_actividad', 'actividad_evaluativa_id'])
                        ->first(fn ($c) => Schema::hasColumn('calificacion', $c));

                    if ($colActCal && Schema::hasTable('actividad_evaluativa')) {
                        $pkAct = Schema::hasColumn('actividad_evaluativa', 'codigo_actividad')
                            ? 'codigo_actividad'
                            : (Schema::hasColumn('actividad_evaluativa', 'id_actividad') ? 'id_actividad' : 'id');
                        $queryCal->leftJoin('actividad_evaluativa as ae', "calificacion.$colActCal", '=', "ae.$pkAct");

                        $colAsigAct = collect(['codigo_asignatura', 'id_asignatura', 'asignatura_id'])
                            ->first(fn ($c) => Schema::hasColumn('actividad_evaluativa', $c));

                        if ($colAsigAct && Schema::hasTable('asignatura')) {
                            $pkAsig = Schema::hasColumn('asignatura', 'codigo_asignatura')
                                ? 'codigo_asignatura'
                                : (Schema::hasColumn('asignatura', 'id_asignatura') ? 'id_asignatura' : 'id');
                            $queryCal->leftJoin('asignatura as asig', "ae.$colAsigAct", '=', "asig.$pkAsig");
                        }
                    }

                    foreach ($queryCal->get() as $idx => $fila) {
                        $pts = (int) ($fila->puntaje ?? $fila->puntos ?? $fila->calificacion ?? $fila->nota ?? 0);
                        $bien = (int) ($fila->aciertos ?? $fila->correctas ?? $fila->preguntas_correctas ?? 0);
                        $totalPreg = (int) ($fila->total_preguntas ?? $fila->total ?? $fila->preguntas_totales ?? 0);

                        if ($totalPreg === 0 && isset($fila->incorrectas)) {
                            $mal = max(0, (int) $fila->incorrectas);
                            $totalPreg = $bien + $mal;
                        } else {
                            $mal = $totalPreg > 0 ? max(0, $totalPreg - $bien) : 0;
                        }

                        $pct = isset($fila->porcentaje)
                            ? (int) $fila->porcentaje
                            : ($totalPreg > 0 ? (int) round(($bien / $totalPreg) * 100) : min(100, max(0, $pts)));

                        $totalBien += $bien;
                        $totalMal += $mal;

                        $resultadosActividades->push([
                            'titulo' => (string) ($fila->nombre_actividad ?? $fila->titulo ?? $fila->nombre ?? ('Actividad #' . ($idx + 1))),
                            'materia' => (string) ($fila->nombre_asignatura ?? $fila->asignatura ?? $fila->materia ?? 'General'),
                            'bien' => $bien,
                            'mal' => $mal,
                            'total' => $totalPreg,
                            'porcentaje' => min(100, max(0, $pct)),
                            'puntaje' => $pts,
                            'fecha' => (string) ($fila->created_at ?? $fila->fecha ?? ''),
                        ]);
                    }
                }
            }

            if (Schema::hasTable('historial_pun')) {
                $colEstHist = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('historial_pun', $c));

                if ($colEstHist) {
                    $filasHist = DB::table('historial_pun')->where($colEstHist, $idEstudiante)->get();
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

            if ($puntosTotales === 0 && $resultadosActividades->isNotEmpty()) {
                $puntosTotales = (int) $resultadosActividades->sum('puntaje');
            }

            if ($resultadosActividades->isNotEmpty()) {
                foreach ($resultadosActividades->groupBy('materia') as $nombreMat => $itemsMat) {
                    $porMateria->push([
                        'materia' => $nombreMat,
                        'porcentaje' => (int) round($itemsMat->avg('porcentaje')),
                        'bien' => (int) $itemsMat->sum('bien'),
                        'mal' => (int) $itemsMat->sum('mal'),
                        'total' => (int) $itemsMat->sum('total'),
                    ]);
                }
            }

            if (Schema::hasTable('progreso')) {
                $colEstProg = collect(['id_estudiante', 'estudiante_id'])
                    ->first(fn ($c) => Schema::hasColumn('progreso', $c));
                if ($colEstProg) {
                    $prog = DB::table('progreso')->where($colEstProg, $idEstudiante)->first();
                    if ($prog && isset($prog->porcentaje)) {
                        $porcentajeAventura = min(100, max(0, (int) $prog->porcentaje));
                    } elseif ($resultadosActividades->isNotEmpty()) {
                        $porcentajeAventura = min(100, (int) round($resultadosActividades->avg('porcentaje')));
                    }
                }
            } elseif ($resultadosActividades->isNotEmpty()) {
                $porcentajeAventura = min(100, (int) round($resultadosActividades->avg('porcentaje')));
            }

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

                    foreach ($filasIns as $idx => $ins) {
                        $insignias->push([
                            'titulo' => (string) ($ins->nombre ?? $ins->titulo ?? ('Insignia #' . ($idx + 1))),
                            'emoji' => (string) ($ins->icono ?? $ins->emoji ?? '🏅'),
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
        $barraNivelPct = min(100, (int) round(($puntosEnNivel / $metaNivel) * 100));

        return [
            'nombreAcudiente' => $nombreAcudiente,
            'avatarAcudienteUrl' => $avatarAcudienteUrl,
            'nombreEstudiante' => $nombreEstudiante,
            'estudiantesConectados' => $estudiantesConectados,
            'estudianteConectadoId' => $idEstudiante,
            'tieneEstudianteConectado' => (bool) $idEstudiante,
            'porcentajeAventura' => $porcentajeAventura,
            'puntosTotales' => $puntosTotales,
            'metaNivel' => $metaNivel,
            'nivel' => $nivel,
            'tituloNivel' => $puntosTotales > 0 ? 'Explorador en marcha' : 'Inicio de aventura',
            'puntosParaSiguiente' => $puntosParaSiguiente,
            'barraNivelPct' => $barraNivelPct,
            'insigniasObtenidas' => $insignias->count(),
            'insignias' => $insignias,
            'resultadosActividades' => $resultadosActividades,
            'porMateria' => $porMateria,
            'totalBien' => $totalBien,
            'totalMal' => $totalMal,
            'materiaParaReforzar' => $porMateria->sortBy('porcentaje')->first(),
        ];
    }

    public function with(): array
    {
        return $this->construirDatosUnion(Auth::user());
    }
}; ?>

<div class="acu-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/style-acudiente.css', 'resources/js/app.js'])

    <header class="acu-navbar">
        <a href="{{ route('acudiente.dashboard') }}" wire:navigate class="acu-brand">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids">
        </a>

        <div class="acu-header-right">
            <nav class="acu-nav">
                <button type="button" wire:click="cambiarPestana('hijo')" class="acu-tab-btn {{ $pestana === 'hijo' ? 'is-active' : '' }}">
                    🏠 Mi hijo/a
                </button>
                <button type="button" wire:click="cambiarPestana('resultados')" class="acu-tab-btn {{ $pestana === 'resultados' ? 'is-active' : '' }}">
                    📊 Resultados
                </button>
                <button type="button" wire:click="cambiarPestana('acompanamiento')" class="acu-tab-btn {{ $pestana === 'acompanamiento' ? 'is-active' : '' }}">
                    🤝 Acompañamiento
                </button>
            </nav>

            <div style="position:relative;">
                <button type="button" wire:click="toggleMenu" class="acu-user-pill">
                    <img
                        src="{{ $avatarAcudienteUrl }}"
                        alt="Avatar de {{ $nombreAcudiente }}"
                        style="width:26px;height:26px;border-radius:9999px;object-fit:cover;flex-shrink:0;"
                    >
                    <span>{{ $nombreAcudiente }}</span>
                    <span>▾</span>
                </button>

                @if ($menuAbierto)
                    <div class="acu-dropdown">
                        <a href="{{ route('settings.profile') }}" wire:navigate class="acu-dropdown-link">
                            Configurar perfil
                        </a>
                        <button type="button" wire:click="cerrarSesion" class="acu-dropdown-logout">
                            Cerrar sesión
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <main class="acu-main">
        <section class="acu-link-bar">
            <div style="display:flex;align-items:center;gap:0.6rem;flex-wrap:wrap;">
                <span style="font-size:0.84rem;font-weight:900;color:#1E3A8A;">Conectar estudiante:</span>
                <form wire:submit="conectarEstudiante" class="acu-link-form">
                    <input
                        type="text"
                        wire:model="identificadorEstudiante"
                        placeholder="T.I., usuario o correo del estudiante"
                        class="acu-input"
                    >
                    <button type="submit" class="acu-btn-primary">Conectar</button>
                </form>
            </div>

            @if ($estudiantesConectados->isNotEmpty())
                <div class="acu-child-chips">
                    @foreach ($estudiantesConectados as $est)
                        <button
                            type="button"
                            wire:click="seleccionarEstudiante({{ $est['id'] }})"
                            class="acu-child-chip {{ (int) $estudianteConectadoId === (int) $est['id'] ? 'is-selected' : '' }}"
                        >
                            {{ $est['nombre'] }}
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($mensajeConexion)
            <div style="background:{{ $errorConexion ? '#FEE2E2' : '#DCFCE7' }};color:{{ $errorConexion ? '#991B1B' : '#166534' }};border-radius:12px;padding:0.65rem 1rem;font-size:0.85rem;font-weight:800;">
                {{ $mensajeConexion }}
            </div>
        @endif

        @if (! $tieneEstudianteConectado)
            <div class="acu-empty">
                Unión pendiente: conecta un estudiante en <strong>acudiente_estudiante</strong> para ver aquí los datos de ambos.
            </div>
        @elseif ($pestana === 'hijo')
            <section class="acu-grid-main">
                <div class="acu-stack">
                    <article class="acu-hero">
                        <div>
                            <h1>Cada pequeño paso cuenta</h1>
                            <p>Unión activa: <strong>{{ $nombreAcudiente }}</strong> (Acudiente) · <strong>{{ $nombreEstudiante }}</strong> (Estudiante).</p>
                        </div>
                        <img src="{{ asset('assets/img/Trofeo.png') }}" alt="Trofeo" style="width:52px;height:52px;object-fit:contain;flex-shrink:0;">
                    </article>

                    <article class="acu-card">
                        <div style="font-size:0.74rem;font-weight:900;color:#64748B;text-transform:uppercase;">Unión acudiente - estudiante</div>
                        <div style="font-size:1.15rem;font-weight:900;margin-top:0.2rem;">{{ $nombreEstudiante }}</div>
                        <div style="font-size:0.82rem;font-weight:700;color:#475569;">Acudiente: {{ $nombreAcudiente }}</div>
                        <div style="font-size:0.84rem;font-weight:700;color:#475569;margin-top:0.2rem;">Nivel {{ $nivel }} · {{ $tituloNivel }}</div>
                        <button
                            type="button"
                            wire:click="cambiarPestana('resultados')"
                            style="margin-top:0.85rem;width:100%;background:#FFFFFF;border:1.5px solid #CBD5E1;border-radius:12px;padding:0.6rem 0.9rem;font-weight:800;font-size:0.85rem;cursor:pointer;"
                        >
                            Ver resultados →
                        </button>
                    </article>

                    <article class="acu-card">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.75rem;">
                            <h2 style="margin:0;font-size:1.05rem;font-weight:900;">Sus logros</h2>
                            <span style="font-size:0.8rem;font-weight:800;color:#2563EB;">{{ $insigniasObtenidas }} obtenidas</span>
                        </div>

                        @if ($insignias->isEmpty())
                            <div class="acu-empty">{{ $nombreEstudiante }} aún no ha obtenido insignias.</div>
                        @else
                            <div style="display:flex;flex-direction:column;gap:0.5rem;">
                                @foreach ($insignias as $ins)
                                    <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:12px;padding:0.55rem 0.8rem;font-weight:800;font-size:0.85rem;">
                                        {{ $ins['emoji'] }} {{ $ins['titulo'] }}
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </article>
                </div>

                <div class="acu-stack">
                    <div class="acu-kpis">
                        <div class="acu-kpi-box">
                            <div style="font-size:0.8rem;font-weight:800;color:#475569;">Aventura actual</div>
                            <div style="font-size:1.55rem;font-weight:900;margin:0.2rem 0;">{{ $porcentajeAventura }}%</div>
                            <div class="acu-bar-track">
                                <div class="acu-bar-fill" style="width:{{ $porcentajeAventura }}%;"></div>
                            </div>
                        </div>

                        <div class="acu-kpi-box">
                            <div style="font-size:0.8rem;font-weight:800;color:#475569;">Camino al nivel {{ $nivel + 1 }}</div>
                            <div style="font-size:1.4rem;font-weight:900;margin:0.2rem 0;">{{ $puntosTotales }}/{{ $metaNivel }} pts</div>
                            <div class="acu-bar-track">
                                <div class="acu-bar-fill" style="width:{{ $barraNivelPct }}%;"></div>
                            </div>
                            <div style="font-size:0.75rem;font-weight:700;color:#64748B;margin-top:0.25rem;">
                                Faltan {{ $puntosParaSiguiente }} puntos para el nivel {{ $nivel + 1 }}
                            </div>
                        </div>

                        <div class="acu-kpi-box">
                            <div style="font-size:0.8rem;font-weight:800;color:#475569;">Preguntas bien / mal</div>
                            <div style="font-size:1.3rem;font-weight:900;margin:0.25rem 0;">
                                <span style="color:#059669;">{{ $totalBien }} bien</span> · <span style="color:#DC2626;">{{ $totalMal }} mal</span>
                            </div>
                            <div style="font-size:0.75rem;font-weight:700;color:#64748B;">
                                {{ $resultadosActividades->count() }} actividad(es)
                            </div>
                        </div>
                    </div>

                    <section class="acu-card">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;margin-bottom:0.85rem;">
                            <h2 style="margin:0;font-size:1.08rem;font-weight:900;">Últimas actividades y resultados</h2>
                            <button type="button" wire:click="cambiarPestana('resultados')" style="background:transparent;border:none;color:#2563EB;font-weight:800;font-size:0.84rem;cursor:pointer;">
                                Ver todos →
                            </button>
                        </div>

                        @if ($porMateria->isEmpty())
                            <div class="acu-empty">{{ $nombreEstudiante }} aún no ha realizado actividades.</div>
                        @else
                            <div style="display:flex;flex-direction:column;gap:0.8rem;">
                                @foreach ($porMateria as $mat)
                                    <div>
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.3rem;">
                                            <span style="font-weight:800;font-size:0.9rem;">{{ $mat['materia'] }}</span>
                                            <span style="font-weight:900;font-size:0.86rem;">
                                                {{ $mat['bien'] }} bien · {{ $mat['mal'] }} mal ({{ $mat['porcentaje'] }}%)
                                            </span>
                                        </div>
                                        <div class="acu-bar-track">
                                            <div class="acu-bar-fill" style="width:{{ $mat['porcentaje'] }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>
            </section>
        @elseif ($pestana === 'resultados')
            <section class="acu-card">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;">
                    <div>
                        <h1 style="margin:0;font-size:1.3rem;font-weight:900;">Resultados de {{ $nombreEstudiante }}</h1>
                        <p style="margin:0.2rem 0 0;font-size:0.84rem;color:#64748B;font-weight:600;">
                            Unión: {{ $nombreAcudiente }} · Actividades realizadas con preguntas bien y preguntas mal.
                        </p>
                    </div>
                    <div style="background:#EFF6FF;border:1px solid #93C5FD;border-radius:12px;padding:0.45rem 0.85rem;font-size:0.84rem;font-weight:800;color:#1E3A8A;">
                        <span style="color:#059669;">{{ $totalBien }} bien</span> · <span style="color:#DC2626;">{{ $totalMal }} mal</span>
                    </div>
                </div>

                @if ($resultadosActividades->isEmpty())
                    <div class="acu-empty">{{ $nombreEstudiante }} aún no ha realizado ninguna actividad.</div>
                @else
                    <div style="display:flex;flex-direction:column;gap:0.7rem;">
                        @foreach ($resultadosActividades as $res)
                            <div class="acu-res-row">
                                <div>
                                    <div style="font-weight:900;font-size:0.95rem;">{{ $res['titulo'] }}</div>
                                    <div style="font-size:0.78rem;color:#64748B;font-weight:700;">
                                        {{ $res['materia'] }}{{ $res['fecha'] !== '' ? ' · ' . $res['fecha'] : '' }}
                                    </div>
                                </div>
                                <div style="display:flex;align-items:center;gap:0.55rem;flex-wrap:wrap;">
                                    <span class="acu-pill-ok">✓ {{ $res['bien'] }} bien</span>
                                    <span class="acu-pill-err">✕ {{ $res['mal'] }} mal</span>
                                    <span class="acu-pill-pct">{{ $res['porcentaje'] }}% · {{ $res['puntaje'] }} pts</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @else
            <section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1.15rem;align-items:start;">
                <article class="acu-card">
                    <h1 style="margin:0 0 0.45rem;font-size:1.2rem;font-weight:900;">Para explorar juntos</h1>
                    @if ($materiaParaReforzar)
                        <p style="margin:0;font-size:0.88rem;color:#334155;font-weight:600;line-height:1.5;">
                            <strong>{{ $materiaParaReforzar['materia'] }}</strong> tiene {{ $materiaParaReforzar['mal'] }} pregunta(s) por reforzar ({{ $materiaParaReforzar['porcentaje'] }}%) en el historial de {{ $nombreEstudiante }}.
                        </p>
                    @else
                        <p style="margin:0;font-size:0.88rem;color:#64748B;font-weight:600;line-height:1.5;">
                            Cuando {{ $nombreEstudiante }} complete actividades, aquí aparecerá qué tema reforzar en casa.
                        </p>
                    @endif
                </article>

                <article class="acu-card" style="display:flex;flex-direction:column;gap:0.8rem;">
                    <h2 style="margin:0;font-size:1.15rem;font-weight:900;">Organiza su práctica</h2>

                    <div>
                        <label style="display:block;font-size:0.78rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Meta de práctica</label>
                        <select wire:model="metaPractica" style="width:100%;border:1.5px solid #CBD5E1;border-radius:12px;padding:0.6rem 0.8rem;font-weight:700;background:#FFFFFF;">
                            <option value="10 minutos al día">10 minutos al día</option>
                            <option value="15 minutos al día">15 minutos al día</option>
                            <option value="20 minutos al día">20 minutos al día</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block;font-size:0.78rem;font-weight:800;color:#475569;margin-bottom:0.25rem;">Recordatorio</label>
                        <select wire:model="recordatorioHorario" style="width:100%;border:1.5px solid #CBD5E1;border-radius:12px;padding:0.6rem 0.8rem;font-weight:700;background:#FFFFFF;">
                            <option value="Lunes a viernes · 5:00 p. m.">Lunes a viernes · 5:00 p. m.</option>
                            <option value="Lunes a viernes · 6:00 p. m.">Lunes a viernes · 6:00 p. m.</option>
                            <option value="Fines de semana · 10:00 a. m.">Fines de semana · 10:00 a. m.</option>
                        </select>
                    </div>

                    <label style="display:flex;align-items:center;justify-content:space-between;font-weight:800;font-size:0.86rem;cursor:pointer;">
                        <span>Recordatorio activado</span>
                        <input type="checkbox" wire:model="recordatorioActivo" style="width:18px;height:18px;cursor:pointer;">
                    </label>

                    <button type="button" wire:click="guardarAcompanamiento" class="acu-btn-primary" style="padding:0.7rem 1rem;">
                        Guardar acompañamiento ✓
                    </button>

                    @if ($mensajeGuardado)
                        <div style="background:#DCFCE7;color:#166534;border-radius:10px;padding:0.5rem 0.8rem;font-size:0.82rem;font-weight:800;">
                            {{ $mensajeGuardado }}
                        </div>
                    @endif
                </article>
            </section>
        @endif
    </main>
</div>