<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.auth')] class extends Component {
    use WithFileUploads;

    public bool $menuAbierto = false;

    // Selector de foto o avatar
    public string $modoImagen = 'avatar';
    public string $avatarSeleccionado = 'gato';
    public $fotoSubida = null;
    public ?string $fotoRutaRelativa = null;
    public ?string $fotoGuardadaUrl = null;

    // Campos de persona y cuenta
    public string $nombre_usuario = '';
    public string $numero_documento = '';
    public string $nombres = '';
    public string $apellidos = '';
    public string $correo = '';
    public string $especialidad = '';

    // Cambio de contraseña
    public string $contrasena_actual = '';
    public string $nueva_contrasena = '';
    public string $nueva_contrasena_confirmation = '';

    public ?string $mensajePerfil = null;
    public ?string $mensajeClave = null;

    public function avataresDisponibles(): array
    {
        return [
            ['key' => 'gato', 'nombre' => 'Gato', 'archivo' => 'FtGato.png'],
            ['key' => 'oso', 'nombre' => 'Oso', 'archivo' => 'FtOso.png'],
            ['key' => 'conejo', 'nombre' => 'Conejo', 'archivo' => 'FtConejo.png'],
            ['key' => 'panda', 'nombre' => 'Panda', 'archivo' => 'FtOsoPanda.png'],
            ['key' => 'zorro', 'nombre' => 'Zorro', 'archivo' => 'FtZorro.png'],
            ['key' => 'leon', 'nombre' => 'León', 'archivo' => 'FtLeon.png'],
        ];
    }

    private function columnaDocumentoPersona(): ?string
    {
        if (! Schema::hasTable('persona')) {
            return null;
        }
        foreach (['numero_documento', 'documento', 'identificacion', 'cedula', 'num_documento'] as $col) {
            if (Schema::hasColumn('persona', $col)) {
                return $col;
            }
        }
        return null;
    }

    private function construirUrlFoto(?string $rutaRelativa): ?string
    {
        if (! $rutaRelativa) {
            return null;
        }

        if (str_starts_with($rutaRelativa, 'http://') || str_starts_with($rutaRelativa, 'https://')) {
            return $rutaRelativa;
        }

        $limpia = ltrim($rutaRelativa, '/');
        if (str_starts_with($limpia, 'storage/')) {
            $limpia = substr($limpia, strlen('storage/'));
        }

        return Storage::disk('public')->url($limpia);
    }

    private function persistirEstadoImagen($user, string $modo, string $avatar, ?string $rutaRelativa): void
    {
        if (! $user) {
            return;
        }

        $url = $this->construirUrlFoto($rutaRelativa);

        $payload = [
            'modo' => $modo,
            'avatar' => $avatar,
            'foto_ruta' => $rutaRelativa,
            'foto_url' => $url,
        ];

        $claveCache = 'edugames_avatar_' . $user->getKey();
        Cache::forever($claveCache, $payload);
        session()->put($claveCache, $payload);
    }

    private function guardarAvatarEnTablas($user, string $valorPersistir): void
    {
        if (! $user) {
            return;
        }

        $tablaUsuario = $user->getTable();
        $pkUsuario = $user->getKeyName();
        $idUsuario = $user->getKey();

        foreach (['avatar', 'foto_perfil', 'foto'] as $colAvatar) {
            if (Schema::hasColumn($tablaUsuario, $colAvatar)) {
                DB::table($tablaUsuario)
                    ->where($pkUsuario, $idUsuario)
                    ->update([$colAvatar => $valorPersistir]);
                break;
            }
        }

        $idPersona = $user->id_persona ?? null;
        if ($idPersona !== null && Schema::hasTable('persona')) {
            $pkPersona = Schema::hasColumn('persona', 'id_persona') ? 'id_persona' : 'id';
            foreach (['avatar', 'foto_perfil', 'foto'] as $colAvatarPer) {
                if (Schema::hasColumn('persona', $colAvatarPer)) {
                    DB::table('persona')
                        ->where($pkPersona, $idPersona)
                        ->update([$colAvatarPer => $valorPersistir]);
                    break;
                }
            }
        }
    }

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $this->nombre_usuario = (string) ($user->nombre_usuario ?? $user->name ?? '');
        $this->correo = (string) ($user->correo ?? $user->email ?? '');

        $idPersona = $user->id_persona ?? null;
        if ($idPersona !== null && Schema::hasTable('persona')) {
            $pkPersona = Schema::hasColumn('persona', 'id_persona') ? 'id_persona' : 'id';
            $persona = DB::table('persona')->where($pkPersona, $idPersona)->first();

            if ($persona) {
                $colDoc = $this->columnaDocumentoPersona();
                if ($colDoc && isset($persona->{$colDoc})) {
                    $this->numero_documento = (string) $persona->{$colDoc};
                }
                $this->nombres = (string) ($persona->nombres ?? $persona->nombre ?? '');
                $this->apellidos = (string) ($persona->apellidos ?? $persona->apellido ?? '');
                if ($this->correo === '') {
                    $this->correo = (string) ($persona->correo ?? $persona->email ?? '');
                }
                if ((int) ($user->id_rol ?? 0) === 2 && isset($persona->especialidad)) {
                    $this->especialidad = (string) $persona->especialidad;
                }
            }

            if ((int) ($user->id_rol ?? 0) === 2 && $this->especialidad === '' && Schema::hasTable('docente')) {
                $docente = DB::table('docente')->where('id_persona', $idPersona)->first();
                if ($docente && isset($docente->especialidad)) {
                    $this->especialidad = (string) $docente->especialidad;
                }
            }
        }

        $guardado = Cache::get('edugames_avatar_' . $user->getKey()) ?? session('edugames_avatar_' . $user->getKey());
        if (is_array($guardado)) {
            $this->modoImagen = $guardado['modo'] ?? 'avatar';
            $this->avatarSeleccionado = $guardado['avatar'] ?? 'gato';
            $this->fotoRutaRelativa = $guardado['foto_ruta'] ?? null;
            $this->fotoGuardadaUrl = $guardado['foto_url'] ?? $this->construirUrlFoto($this->fotoRutaRelativa);

            if ($this->modoImagen === 'foto' && empty($this->fotoGuardadaUrl)) {
                $this->modoImagen = 'avatar';
            }
        }
    }

    public function seleccionarModoFoto(): void
    {
        $this->modoImagen = 'foto';
        $user = Auth::user();
        if ($user && ($this->fotoRutaRelativa || $this->fotoGuardadaUrl)) {
            $this->persistirEstadoImagen($user, 'foto', $this->avatarSeleccionado, $this->fotoRutaRelativa ?? $this->fotoGuardadaUrl);
        }
    }

    public function seleccionarAvatar(string $key): void
    {
        $this->modoImagen = 'avatar';
        $this->avatarSeleccionado = $key;
        $this->fotoSubida = null;

        $this->persistirEstadoImagen(Auth::user(), 'avatar', $this->avatarSeleccionado, $this->fotoRutaRelativa);
    }

    public function updatedFotoSubida(): void
    {
        $this->validate([
            'fotoSubida' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        if (! $this->fotoSubida) {
            return;
        }

        $rutaGuardada = $this->fotoSubida->store('avatars', 'public');
        $this->fotoRutaRelativa = $rutaGuardada;
        $this->fotoGuardadaUrl = $this->construirUrlFoto($rutaGuardada);
        $this->modoImagen = 'foto';

        $user = Auth::user();
        $this->persistirEstadoImagen($user, 'foto', $this->avatarSeleccionado, $this->fotoRutaRelativa);
        $this->guardarAvatarEnTablas($user, $this->fotoRutaRelativa);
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

    public function guardarPerfil(): void
    {
        $this->mensajePerfil = null;
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $esDocente = (int) ($user->id_rol ?? 0) === 2;

        $tablaUsuario = $user->getTable();
        $pkUsuario = $user->getKeyName();
        $idUsuario = $user->getKey();
        $colUsuario = Schema::hasColumn($tablaUsuario, 'nombre_usuario') ? 'nombre_usuario' : 'name';

        $this->validate([
            'nombre_usuario' => [
                'required',
                'string',
                'max:80',
                Rule::unique($tablaUsuario, $colUsuario)->ignore($idUsuario, $pkUsuario),
            ],
            'numero_documento' => ['nullable', 'string', 'max:40'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'correo' => ['nullable', 'email', 'max:120'],
            'especialidad' => $esDocente ? ['nullable', 'string', 'max:120'] : ['nullable'],
            'fotoSubida' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        if ($this->fotoSubida) {
            $rutaGuardada = $this->fotoSubida->store('avatars', 'public');
            $this->fotoRutaRelativa = $rutaGuardada;
            $this->fotoGuardadaUrl = $this->construirUrlFoto($rutaGuardada);
            $this->modoImagen = 'foto';
        }

        if ($this->modoImagen === 'foto' && empty($this->fotoGuardadaUrl) && ! empty($this->fotoRutaRelativa)) {
            $this->fotoGuardadaUrl = $this->construirUrlFoto($this->fotoRutaRelativa);
        }

        if ($this->modoImagen === 'foto' && empty($this->fotoGuardadaUrl)) {
            $this->modoImagen = 'avatar';
        }

        $valorAvatarPersistir = $this->modoImagen === 'foto' && $this->fotoRutaRelativa
            ? $this->fotoRutaRelativa
            : $this->avatarSeleccionado;

        $this->persistirEstadoImagen($user, $this->modoImagen, $this->avatarSeleccionado, $this->fotoRutaRelativa);

        $datosUsuario = [
            $colUsuario => trim($this->nombre_usuario),
        ];

        if ($this->correo !== '') {
            if (Schema::hasColumn($tablaUsuario, 'correo')) {
                $datosUsuario['correo'] = trim($this->correo);
            } elseif (Schema::hasColumn($tablaUsuario, 'email')) {
                $datosUsuario['email'] = trim($this->correo);
            }
        }

        foreach (['avatar', 'foto_perfil', 'foto'] as $colAvatar) {
            if (Schema::hasColumn($tablaUsuario, $colAvatar)) {
                $datosUsuario[$colAvatar] = $valorAvatarPersistir;
                break;
            }
        }

        DB::table($tablaUsuario)->where($pkUsuario, $idUsuario)->update($datosUsuario);

        $idPersona = $user->id_persona ?? null;
        if ($idPersona !== null && Schema::hasTable('persona')) {
            $pkPersona = Schema::hasColumn('persona', 'id_persona') ? 'id_persona' : 'id';
            $datosPersona = [];

            $colDoc = $this->columnaDocumentoPersona();
            if ($colDoc) {
                $datosPersona[$colDoc] = trim($this->numero_documento) !== '' ? trim($this->numero_documento) : null;
            }

            if (Schema::hasColumn('persona', 'nombres')) {
                $datosPersona['nombres'] = trim($this->nombres);
            } elseif (Schema::hasColumn('persona', 'nombre')) {
                $datosPersona['nombre'] = trim($this->nombres);
            }

            if (Schema::hasColumn('persona', 'apellidos')) {
                $datosPersona['apellidos'] = trim($this->apellidos);
            } elseif (Schema::hasColumn('persona', 'apellido')) {
                $datosPersona['apellido'] = trim($this->apellidos);
            }

            if (Schema::hasColumn('persona', 'correo')) {
                $datosPersona['correo'] = $this->correo !== '' ? trim($this->correo) : null;
            } elseif (Schema::hasColumn('persona', 'email')) {
                $datosPersona['email'] = $this->correo !== '' ? trim($this->correo) : null;
            }

            if ($esDocente && Schema::hasColumn('persona', 'especialidad')) {
                $datosPersona['especialidad'] = trim($this->especialidad) !== '' ? trim($this->especialidad) : null;
            }

            foreach (['avatar', 'foto_perfil', 'foto'] as $colAvatarPer) {
                if (Schema::hasColumn('persona', $colAvatarPer)) {
                    $datosPersona[$colAvatarPer] = $valorAvatarPersistir;
                    break;
                }
            }

            if (! empty($datosPersona)) {
                DB::table('persona')->where($pkPersona, $idPersona)->update($datosPersona);
            }

            if ($esDocente && Schema::hasTable('docente') && Schema::hasColumn('docente', 'especialidad')) {
                DB::table('docente')
                    ->where('id_persona', $idPersona)
                    ->update(['especialidad' => trim($this->especialidad) !== '' ? trim($this->especialidad) : null]);
            }
        }

        $this->fotoSubida = null;
        $this->mensajePerfil = $this->modoImagen === 'foto'
            ? 'Foto personalizada y perfil guardados correctamente.'
            : 'Perfil y avatar guardados correctamente.';
    }

    public function actualizarContrasena(): void
    {
        $this->mensajeClave = null;
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $this->validate([
            'contrasena_actual' => ['required', 'string'],
            'nueva_contrasena' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $hashActual = (string) ($user->contrasena ?? $user->password ?? '');
        if (! Hash::check($this->contrasena_actual, $hashActual)) {
            $this->addError('contrasena_actual', 'La contraseña actual no es correcta.');
            return;
        }

        $tablaUsuario = $user->getTable();
        $pkUsuario = $user->getKeyName();
        $colClave = Schema::hasColumn($tablaUsuario, 'contrasena') ? 'contrasena' : 'password';

        DB::table($tablaUsuario)
            ->where($pkUsuario, $user->getKey())
            ->update([$colClave => Hash::make($this->nueva_contrasena)]);

        $this->reset(['contrasena_actual', 'nueva_contrasena', 'nueva_contrasena_confirmation']);
        $this->mensajeClave = 'Contraseña actualizada con éxito.';
    }

    public function with(): array
    {
        $user = Auth::user();
        $idRol = (int) ($user->id_rol ?? 0);
        $esDocente = $idRol === 2;
        $avatares = $this->avataresDisponibles();
        $avatarActualObj = collect($avatares)->firstWhere('key', $this->avatarSeleccionado) ?? $avatares[0];

        $urlFoto = $this->fotoGuardadaUrl ?: $this->construirUrlFoto($this->fotoRutaRelativa);
        $tieneFoto = $this->modoImagen === 'foto' && ! empty($urlFoto);

        if ($tieneFoto) {
            $imagenPreview = $urlFoto;
            $textoSeleccion = 'Foto personalizada activa';
        } else {
            $imagenPreview = asset('assets/img/' . $avatarActualObj['archivo']);
            $textoSeleccion = $avatarActualObj['nombre'] . ' seleccionado';
        }

        $nombreRol = match ($idRol) {
            4 => 'Administrador',
            2 => 'Docente',
            1 => 'Estudiante',
            3 => 'Acudiente',
            default => 'Usuario',
        };

        $nombreVisible = trim($this->nombres) !== ''
            ? trim($this->nombres)
            : ($this->nombre_usuario !== '' ? $this->nombre_usuario : $nombreRol);

        return [
            'usuario' => $user,
            'idRol' => $idRol,
            'esDocente' => $esDocente,
            'nombreRol' => $nombreRol,
            'nombreVisible' => $nombreVisible,
            'avatares' => $avatares,
            'imagenPreview' => $imagenPreview,
            'textoSeleccion' => $textoSeleccion,
            'esFotoReal' => $tieneFoto,
        ];
    }
}; ?>

<div class="cfg-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/perfil-usuario.css'])

    <header class="cfg-navbar">
        <a href="{{ $idRol === 4 && Route::has('admin.dashboard') ? route('admin.dashboard') : ($idRol === 2 ? route('docente.dashboard') : ($idRol === 1 && Route::has('estudiante.dashboard') ? route('estudiante.dashboard') : url('/'))) }}" wire:navigate class="cfg-brand">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids">
        </a>

        <nav class="cfg-nav-links">
            @if ($idRol === 4)
                <a href="{{ route('admin.dashboard') }}" wire:navigate class="cfg-nav-link">
                    <span>Inicio</span>
                </a>
                <a href="{{ route('roles.index') }}" wire:navigate class="cfg-nav-link">
                    <span>Roles</span>
                </a>
                <a href="{{ route('personas.index') }}" wire:navigate class="cfg-nav-link">
                    <span>Personas</span>
                </a>
                <a href="{{ route('usuarios.index') }}" wire:navigate class="cfg-nav-link">
                    <span>Usuarios</span>
                </a>
            @elseif ($idRol === 2)
                <a href="{{ route('docente.dashboard') }}" wire:navigate class="cfg-nav-link">
                    <img src="{{ asset('assets/img/CasaDash.png') }}" alt="Inicio" class="cfg-nav-icon">
                    <span>Inicio</span>
                </a>
                <a href="{{ route('docente.actividades.index') }}" wire:navigate class="cfg-nav-link">
                    <img src="{{ asset('assets/img/ActividadesDash.png') }}" alt="Actividades" class="cfg-nav-icon">
                    <span>Actividades</span>
                </a>
                <a href="{{ route('docente.estudiantes.index') }}" wire:navigate class="cfg-nav-link">
                    <img src="{{ asset('assets/img/EstudiantesDash.png') }}" alt="Mis estudiantes" class="cfg-nav-icon">
                    <span>Mis estudiantes</span>
                </a>
            @elseif ($idRol === 1)
                <a href="{{ Route::has('estudiante.dashboard') ? route('estudiante.dashboard') : url('/dashboard') }}" wire:navigate class="cfg-nav-link">
                    <span>Inicio</span>
                </a>
                <a href="{{ Route::has('estudiante.actividades') ? route('estudiante.actividades') : url('/dashboard') }}" wire:navigate class="cfg-nav-link">
                    <span>Actividades</span>
                </a>
            @else
                <a href="{{ url('/dashboard') }}" wire:navigate class="cfg-nav-link">
                    <span>Panel principal</span>
                </a>
            @endif
        </nav>

        <div class="cfg-profile-menu">
            <button type="button" wire:click="toggleMenu" class="cfg-account-btn">
                <img src="{{ $imagenPreview }}" alt="Avatar" class="cfg-account-avatar">
                <div>
                    <span class="cfg-account-title">{{ $nombreVisible }}</span>
                    <span class="cfg-account-sub">{{ $nombreRol }}</span>
                </div>
                <span>▾</span>
            </button>

            @if ($menuAbierto)
                <div class="cfg-dropdown">
                    <a href="{{ route('settings.profile') }}" wire:navigate class="cfg-dropdown-item">
                        Configurar perfil
                    </a>
                    <button type="button" wire:click="cerrarSesion" class="cfg-dropdown-item danger">
                        Cerrar sesión
                    </button>
                </div>
            @endif
        </div>
    </header>

    <main class="cfg-container">
        <section class="cfg-hero">
            <div>
                <div class="cfg-breadcrumb">Mi perfil / Configuración · {{ $nombreRol }}</div>
                <h1>Configuración de perfil</h1>
                <p>Elige tu avatar o foto y actualiza tus datos personales en EduGames Kids.</p>
            </div>
            @if (file_exists(public_path('assets/img/Cohete.png')))
                <img src="{{ asset('assets/img/Cohete.png') }}" alt="EduGames Kids" class="cfg-hero-rocket">
            @endif
        </section>

        @if ($mensajePerfil)
            <div class="cfg-alert-ok">{{ $mensajePerfil }}</div>
        @endif

        <form wire:submit="guardarPerfil" class="cfg-card">
            <h2 class="cfg-card-title">Tu foto o avatar</h2>
            <p class="cfg-card-sub">Elige una opción para tu imagen de perfil.</p>

            <div class="cfg-photo-layout">
                <div class="cfg-preview-box">
                    <div class="cfg-preview-ring">
                        <img
                            src="{{ $imagenPreview }}"
                            alt="Avatar actual"
                            class="{{ $esFotoReal ? 'is-custom-photo' : '' }}"
                        >
                    </div>
                    <div class="cfg-preview-name">{{ $nombreVisible }}</div>
                    <div class="cfg-preview-label">{{ $esFotoReal ? 'Foto actual' : 'Avatar actual' }}</div>
                </div>

                <div
                    class="cfg-option-box {{ $modoImagen === 'foto' ? 'active' : '' }}"
                    wire:click="seleccionarModoFoto"
                >
                    <div>
                        <div class="cfg-option-head">
                            <input
                                type="radio"
                                name="modoImagen"
                                value="foto"
                                {{ $modoImagen === 'foto' ? 'checked' : '' }}
                            >
                            <span>Usar una foto</span>
                        </div>
                        <div class="cfg-option-desc">Sube una imagen desde tu dispositivo.</div>
                    </div>

                    <div>
                        <label class="cfg-upload-btn" @click.stop>
                            <span>↑ Subir foto</span>
                            <input
                                type="file"
                                wire:model="fotoSubida"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                style="display: none;"
                            >
                        </label>
                        <div class="cfg-file-hint">JPG o PNG · Máximo 5 MB</div>
                        @error('fotoSubida') <div class="cfg-error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="cfg-option-box {{ $modoImagen === 'avatar' ? 'active' : '' }}">
                    <div>
                        <div class="cfg-option-head">
                            <input
                                type="radio"
                                name="modoImagen"
                                value="avatar"
                                wire:click="seleccionarAvatar('{{ $avatarSeleccionado }}')"
                                {{ $modoImagen === 'avatar' ? 'checked' : '' }}
                            >
                            <span>Usar un avatar</span>
                        </div>

                        <div class="cfg-avatars-grid">
                            @foreach ($avatares as $av)
                                <button
                                    type="button"
                                    wire:click="seleccionarAvatar('{{ $av['key'] }}')"
                                    class="cfg-avatar-item {{ $modoImagen === 'avatar' && $avatarSeleccionado === $av['key'] ? 'selected' : '' }}"
                                >
                                    <div class="cfg-avatar-thumb">
                                        <img src="{{ asset('assets/img/' . $av['archivo']) }}" alt="{{ $av['nombre'] }}">
                                    </div>
                                    <span class="cfg-avatar-name">{{ $av['nombre'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="cfg-selected-caption">{{ $textoSeleccion }}</div>
                </div>
            </div>

            <div style="margin-top: 1.5rem;">
                <h2 class="cfg-card-title">Datos de persona y cuenta</h2>
                <p class="cfg-card-sub">Información básica del perfil ({{ $nombreRol }}).</p>

                <div class="cfg-subcard">
                    <div class="cfg-fields-2">
                        <div class="cfg-field">
                            <label for="numero_documento">Número de documento</label>
                            <input id="numero_documento" type="text" wire:model="numero_documento" class="cfg-input" placeholder="Ej. 1020304050">
                            @error('numero_documento') <span class="cfg-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="cfg-field">
                            <label for="nombre_usuario">Nombre de usuario *</label>
                            <input id="nombre_usuario" type="text" wire:model="nombre_usuario" class="cfg-input">
                            @error('nombre_usuario') <span class="cfg-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="cfg-field">
                            <label for="nombres">Nombres *</label>
                            <input id="nombres" type="text" wire:model="nombres" class="cfg-input" placeholder="Escribe los nombres">
                            @error('nombres') <span class="cfg-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="cfg-field">
                            <label for="apellidos">Apellidos *</label>
                            <input id="apellidos" type="text" wire:model="apellidos" class="cfg-input" placeholder="Escribe los apellidos">
                            @error('apellidos') <span class="cfg-error">{{ $message }}</span> @enderror
                        </div>

                        <div class="cfg-field {{ $esDocente ? '' : 'full' }}">
                            <label for="correo">Correo electrónico</label>
                            <input id="correo" type="email" wire:model="correo" class="cfg-input" placeholder="correo@ejemplo.com">
                            @error('correo') <span class="cfg-error">{{ $message }}</span> @enderror
                        </div>

                        @if ($esDocente)
                            <div class="cfg-field">
                                <label for="especialidad">Especialidad</label>
                                <input id="especialidad" type="text" wire:model="especialidad" class="cfg-input" placeholder="Ej. Matemáticas, Ciencias, Lenguaje">
                                @error('especialidad') <span class="cfg-error">{{ $message }}</span> @enderror
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="cfg-actions">
                <button type="submit" class="cfg-btn-primary">Guardar cambios</button>
            </div>
        </form>

        <section class="cfg-card">
            <h2 class="cfg-card-title">Cambiar contraseña</h2>
            <p class="cfg-card-sub">Actualiza la clave de acceso de tu cuenta.</p>

            @if ($mensajeClave)
                <div class="cfg-alert-ok">{{ $mensajeClave }}</div>
            @endif

            <form wire:submit="actualizarContrasena">
                <div class="cfg-fields-2">
                    <div class="cfg-field full">
                        <label for="contrasena_actual">Contraseña actual</label>
                        <input id="contrasena_actual" type="password" wire:model="contrasena_actual" class="cfg-input">
                        @error('contrasena_actual') <span class="cfg-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="cfg-field">
                        <label for="nueva_contrasena">Nueva contraseña</label>
                        <input id="nueva_contrasena" type="password" wire:model="nueva_contrasena" class="cfg-input">
                        @error('nueva_contrasena') <span class="cfg-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="cfg-field">
                        <label for="nueva_contrasena_confirmation">Confirmar nueva contraseña</label>
                        <input id="nueva_contrasena_confirmation" type="password" wire:model="nueva_contrasena_confirmation" class="cfg-input">
                    </div>
                </div>

                <div class="cfg-actions">
                    <button type="submit" class="cfg-btn-primary">Actualizar contraseña</button>
                </div>
            </form>
        </section>
    </main>
</div>