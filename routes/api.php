<?php

use App\Models\Actividad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::get('/estado-bd', function () {
    return response()->json([
        'ok' => true,
        'base_datos' => config('database.connections.mysql.database'),
    ]);
});

Route::get('/actividades', function () {
    return response()->json([
        'ok' => true,
        'bd' => env('DB_DATABASE'),
        'actividades' => [],
    ]);
});

Route::post('/registro', function (Request $request) {
    $validated = $request->validate([
        'rol'             => ['required', 'string', 'in:estudiante,docente,acudiente'],
        'nombre_usuario'  => ['required', 'string', 'max:100', 'unique:usuario,nombre_usuario'],
        'password'        => ['required', 'string', 'min:4'],
        'nombre_completo' => ['required', 'string', 'max:150'],
        'num_documento'   => ['required', 'string', 'max:50', 'unique:persona,num_documento'],
        'correo'          => ['required', 'email', 'max:150', 'unique:persona,correo'],
        'especialidad'    => ['nullable', 'string', 'max:100'],
        'parentesco'      => ['nullable', 'string', 'max:100'],
        'codigo_curso'    => ['nullable', 'integer'],
    ]);

    $mapaRolesId = [
        'estudiante' => 1,
        'docente'    => 2,
        'acudiente'  => 3,
    ];

    $rolLower = strtolower(trim($validated['rol']));
    $idRol = $mapaRolesId[$rolLower];

    if ($rolLower === 'docente' && empty(trim((string) ($validated['especialidad'] ?? '')))) {
        return response()->json([
            'message' => 'La especialidad es obligatoria para docentes.',
            'errors'  => [
                'especialidad' => ['La especialidad es obligatoria para docentes.'],
            ],
        ], 422);
    }

    $partesNombre = preg_split('/\s+/', trim($validated['nombre_completo']), 2);
    $nombres = $partesNombre[0] ?? '';
    $apellidos = $partesNombre[1] ?? '';

    $resultado = DB::transaction(function () use (
        $validated,
        $idRol,
        $rolLower,
        $nombres,
        $apellidos
    ) {
        $idPersona = DB::table('persona')->insertGetId([
            'num_documento' => trim($validated['num_documento']),
            'nombres'       => $nombres,
            'apellidos'     => $apellidos,
            'correo'        => strtolower(trim($validated['correo'])),
        ]);

        $nombreUsuario = trim($validated['nombre_usuario']);

        $idUsuario = DB::table('usuario')->insertGetId([
            'id_persona'     => $idPersona,
            'id_rol'         => $idRol,
            'nombre_usuario' => $nombreUsuario,
            'contrasena'     => Hash::make($validated['password']),
            'estado'         => 'Activo',
        ]);

        $idDocente = null;
        $idAcudiente = null;
        $idEstudiante = null;
        $especialidadLimpia = null;
        $parentescoLimpio = null;
        $codigoCurso = null;

        if ($rolLower === 'docente') {
            $especialidadLimpia = trim((string) $validated['especialidad']);
            $idDocente = DB::table('docente')->insertGetId([
                'id_persona'   => $idPersona,
                'especialidad' => $especialidadLimpia,
            ]);
        } elseif ($rolLower === 'acudiente') {
            $parentescoIngresado = trim((string) ($validated['parentesco'] ?? ''));
            $parentescoLimpio = $parentescoIngresado !== '' ? $parentescoIngresado : 'Acudiente';
            $idAcudiente = DB::table('acudiente')->insertGetId([
                'id_persona' => $idPersona,
                'parentesco' => $parentescoLimpio,
            ]);
        } elseif ($rolLower === 'estudiante') {
            $codigoCurso = !empty($validated['codigo_curso']) ? (int) $validated['codigo_curso'] : 1;
            $idEstudiante = DB::table('estudiante')->insertGetId([
                'id_persona'   => $idPersona,
                'codigo_curso' => $codigoCurso,
                'estado'       => 'ACTIVO',
            ]);
        }

        return [
            'id'            => $idUsuario,
            'id_persona'    => $idPersona,
            'id_docente'    => $idDocente,
            'id_acudiente'  => $idAcudiente,
            'id_estudiante' => $idEstudiante,
            'nombre_perfil' => $nombreUsuario,
            'rol'           => $rolLower,
            'especialidad'  => $especialidadLimpia,
            'parentesco'    => $parentescoLimpio,
            'codigo_curso'  => $codigoCurso,
        ];
    });

    return response()->json([
        'message' => 'Cuenta creada correctamente.',
        'user'    => $resultado,
    ], 201);
});

Route::post('/login', function (Request $request) {
    $request->validate([
        'nombre_perfil' => ['required', 'string'],
        'password'      => ['required', 'string'],
        'rol'           => ['required', 'string'],
    ]);

    $nombreUsuario = trim($request->input('nombre_perfil'));
    $password      = $request->input('password');
    $rolSolicitado = strtolower(trim($request->input('rol')));

    $usuario = DB::table('usuario')
        ->where('nombre_usuario', $nombreUsuario)
        ->first();

    if (!$usuario) {
        return response()->json([
            'message' => 'Usuario o contraseña incorrectos.',
        ], 401);
    }

    if (strtolower((string) $usuario->estado) !== 'activo') {
        return response()->json([
            'message' => 'Este usuario no está activo.',
        ], 403);
    }

    $hashGuardado = (string) $usuario->contrasena;
    $passwordValida = str_starts_with($hashGuardado, '$2y$') || str_starts_with($hashGuardado, '$2a$')
        ? Hash::check($password, $hashGuardado)
        : hash_equals($hashGuardado, $password);

    if (!$passwordValida) {
        return response()->json([
            'message' => 'Usuario o contraseña incorrectos.',
        ], 401);
    }

    $mapaRoles = [
        1 => 'estudiante',
        2 => 'docente',
        3 => 'acudiente',
    ];

    $rolReal = $mapaRoles[(int) $usuario->id_rol] ?? null;

    if ($rolReal !== null && $rolReal !== $rolSolicitado) {
        return response()->json([
            'message' => "El perfil seleccionado no coincide con la cuenta ({$rolSolicitado}).",
        ], 403);
    }

    return response()->json([
        'user' => [
            'id'            => $usuario->id_usuario,
            'nombre_perfil' => $usuario->nombre_usuario,
            'rol'           => $rolReal ?? $rolSolicitado,
        ],
    ], 200);
});