<?php

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;

    public ?int $editId = null;
    public string $id_persona = '';
    public string $id_rol = '';
    public string $nombre_usuario = '';
    public string $contrasena = '';
    public string $estado = 'Activo';

    private function contrasenaEstaCifrada(?string $clave): bool
    {
        if (! is_string($clave) || $clave === '') {
            return false;
        }

        return (password_get_info($clave)['algo'] ?? 0) !== 0;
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

    public function guardar(): void
    {
        $reglaClave = $this->editId
            ? ['nullable', 'string', 'min:6', 'max:100']
            : ['required', 'string', 'min:6', 'max:100'];

        $validated = $this->validate([
            'id_persona' => ['required', 'integer', Rule::exists('persona', 'id_persona')],
            'id_rol' => ['required', 'integer', Rule::exists('rol', 'id_rol')],
            'nombre_usuario' => [
                'required',
                'string',
                'max:50',
                Rule::unique('usuario', 'nombre_usuario')->ignore($this->editId, 'id_usuario'),
            ],
            'contrasena' => $reglaClave,
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ], [
            'id_persona.required' => 'Selecciona una persona.',
            'id_persona.exists' => 'La persona seleccionada no existe.',
            'id_rol.required' => 'Selecciona un rol.',
            'id_rol.exists' => 'El rol seleccionado no existe.',
            'nombre_usuario.required' => 'El nombre de usuario es obligatorio.',
            'nombre_usuario.unique' => 'Ese nombre de usuario ya está en uso.',
            'contrasena.required' => 'La contraseña es obligatoria al crear un usuario.',
            'contrasena.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'estado.required' => 'Selecciona el estado.',
        ]);

        $datos = [
            'id_persona' => (int) $validated['id_persona'],
            'id_rol' => (int) $validated['id_rol'],
            'nombre_usuario' => trim($validated['nombre_usuario']),
            'estado' => $validated['estado'],
        ];

        if ($this->editId) {
            $usuarioActual = User::findOrFail($this->editId);
            $claveActual = (string) ($usuarioActual->getRawOriginal('contrasena') ?? $usuarioActual->contrasena ?? '');

            if (! empty($validated['contrasena'])) {
                $datos['contrasena'] = Hash::make($validated['contrasena']);
            } elseif (! $this->contrasenaEstaCifrada($claveActual)) {
                // Si sigue sin contraseña cifrada, forzamos estado Inactivo
                $datos['estado'] = 'Inactivo';
            }

            User::where('id_usuario', $this->editId)->update($datos);
            session()->flash('status', 'Usuario actualizado correctamente.');
        } else {
            $datos['contrasena'] = Hash::make($validated['contrasena']);
            User::create($datos);
            session()->flash('status', 'Usuario registrado correctamente.');
        }

        $this->limpiar();
    }

    public function editar(int $id_usuario): void
    {
        $usuarioObj = User::findOrFail($id_usuario);
        $claveActual = (string) ($usuarioObj->getRawOriginal('contrasena') ?? $usuarioObj->contrasena ?? '');
        $cifrada = $this->contrasenaEstaCifrada($claveActual);

        $this->editId = $usuarioObj->id_usuario;
        $this->id_persona = (string) $usuarioObj->id_persona;
        $this->id_rol = (string) $usuarioObj->id_rol;
        $this->nombre_usuario = (string) $usuarioObj->nombre_usuario;
        $this->contrasena = '';
        $this->estado = $cifrada ? (string) ($usuarioObj->estado ?? 'Activo') : 'Inactivo';
        $this->resetValidation();
    }

    public function cambiarEstado(int $id_usuario): void
    {
        $usuarioObj = User::findOrFail($id_usuario);
        $claveActual = (string) ($usuarioObj->getRawOriginal('contrasena') ?? $usuarioObj->contrasena ?? '');

        if (! $this->contrasenaEstaCifrada($claveActual)) {
            $usuarioObj->update(['estado' => 'Inactivo']);
            session()->flash('error', 'Este usuario no tiene contraseña cifrada y permanece desactivado (Inactivo). Edítalo y asígnale una contraseña para activarlo.');
            return;
        }

        $nuevoEstado = ($usuarioObj->estado ?? 'Activo') === 'Activo' ? 'Inactivo' : 'Activo';
        $usuarioObj->update(['estado' => $nuevoEstado]);
        session()->flash('status', "Estado cambiado a {$nuevoEstado}.");
    }

    public function eliminar(int $id_usuario): void
    {
        if ((int) Auth::id() === $id_usuario) {
            session()->flash('error', 'No puedes eliminar tu propia cuenta mientras estás en sesión.');
            return;
        }

        User::where('id_usuario', $id_usuario)->delete();

        if ($this->editId === $id_usuario) {
            $this->limpiar();
        }

        session()->flash('status', 'Usuario eliminado correctamente.');
    }

    public function limpiar(): void
    {
        $this->editId = null;
        $this->id_persona = '';
        $this->id_rol = '';
        $this->nombre_usuario = '';
        $this->contrasena = '';
        $this->estado = 'Activo';
        $this->resetValidation();
    }

    public function with(): array
    {
        $usuarios = User::with(['persona', 'rol'])->orderByDesc('id_usuario')->get()->map(function ($u) {
            $claveRaw = (string) ($u->getRawOriginal('contrasena') ?? $u->contrasena ?? '');
            $cifrada = $this->contrasenaEstaCifrada($claveRaw);
            $estadoEfectivo = $cifrada ? (($u->estado ?? 'Activo') === 'Activo' ? 'Activo' : 'Inactivo') : 'Inactivo';

            $u->clave_cifrada = $cifrada;
            $u->estado_efectivo = $estadoEfectivo;

            return $u;
        });

        return [
            'usuario' => Auth::user(),
            'usuarios' => $usuarios,
            'personas' => Persona::orderBy('nombres')->orderBy('apellidos')->get(),
            'roles' => Rol::orderBy('id_rol')->get(),
        ];
    }
}; ?>

<div class="adm-page crud-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/dashboard-admin.css', 'resources/css/style-crud.css'])

    <header class="adm-navbar">
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="adm-brand">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids">
        </a>

        <nav class="adm-nav-links">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="adm-nav-link">
                <span>Inicio</span>
            </a>
            <a href="{{ route('roles.index') }}" wire:navigate class="adm-nav-link">
                <span>Roles</span>
            </a>
            <a href="{{ route('personas.index') }}" wire:navigate class="adm-nav-link">
                <span>Personas</span>
            </a>
            <a href="{{ route('usuarios.index') }}" wire:navigate class="adm-nav-link active">
                <span>Usuarios</span>
            </a>
        </nav>

        <div class="adm-profile-menu">
            <button type="button" wire:click="toggleMenu" class="adm-account-btn">
                <img
                    src="{{ edugames_avatar_url($usuario) }}"
                    alt="Avatar de {{ $usuario?->nombre_usuario ?? 'Administrador' }}"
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

    <div class="crud-container">
        <header class="crud-header">
            <div class="crud-title-group">
                <span class="crud-title-badge">U</span>
                <div>
                    <h1 class="crud-title">Usuarios</h1>
                </div>
            </div>
        </header>

        @if (session('status'))
            <div class="crud-alert-success">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="crud-alert-error">
                {{ session('error') }}
            </div>
        @endif

        <section class="crud-form-card">
            <h2 class="crud-form-heading">{{ $editId ? 'Editar usuario' : 'Registrar usuario' }}</h2>

            <form wire:submit="guardar">
                <div class="crud-grid-2">
                    <div class="crud-field">
                        <label for="id_persona" class="crud-label">Persona</label>
                        <select id="id_persona" wire:model="id_persona" class="crud-select">
                            <option value="">Selecciona una persona...</option>
                            @foreach ($personas as $per)
                                <option value="{{ $per->id_persona }}">
                                    {{ trim(($per->nombres ?? '') . ' ' . ($per->apellidos ?? '')) }} ({{ $per->num_documento }})
                                </option>
                            @endforeach
                        </select>
                        @error('id_persona')
                            <p class="crud-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="crud-field">
                        <label for="id_rol" class="crud-label">Rol</label>
                        <select id="id_rol" wire:model="id_rol" class="crud-select">
                            <option value="">Selecciona un rol...</option>
                            @foreach ($roles as $r)
                                <option value="{{ $r->id_rol }}">{{ $r->nombre_rol }}</option>
                            @endforeach
                        </select>
                        @error('id_rol')
                            <p class="crud-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="crud-field">
                        <label for="nombre_usuario" class="crud-label">Nombre de usuario</label>
                        <input
                            type="text"
                            id="nombre_usuario"
                            wire:model="nombre_usuario"
                            maxlength="50"
                            placeholder="Ej. prof_carlos"
                            class="crud-input"
                        />
                        @error('nombre_usuario')
                            <p class="crud-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="crud-field">
                        <label for="estado" class="crud-label">Estado</label>
                        <select id="estado" wire:model="estado" class="crud-select">
                            <option value="Activo">Activo</option>
                            <option value="Inactivo">Inactivo</option>
                        </select>
                        @error('estado')
                            <p class="crud-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="crud-field" style="grid-column: 1 / -1;">
                        <label for="contrasena" class="crud-label">
                            Contraseña {{ $editId ? '(asigna una contraseña para cifrarla y activar la cuenta si aún no lo está)' : '' }}
                        </label>
                        <input
                            type="password"
                            id="contrasena"
                            wire:model="contrasena"
                            placeholder="{{ $editId ? 'Nueva contraseña para cifrar/actualizar' : 'Mínimo 6 caracteres' }}"
                            class="crud-input"
                        />
                        @error('contrasena')
                            <p class="crud-error-text">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="crud-form-actions">
                    <button type="submit" class="btn-crud-save">
                        {{ $editId ? 'Actualizar' : 'Guardar' }}
                    </button>
                    @if ($editId)
                        <button type="button" wire:click="limpiar" class="btn-crud-cancel">
                            Cancelar
                        </button>
                    @endif
                </div>
            </form>
        </section>

        <section class="crud-table-card">
            <h2 class="crud-form-heading">Listado de usuarios</h2>

            <div class="crud-table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Persona</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($usuarios as $u)
                            @php
                                $nombrePer = $u->persona
                                    ? trim(($u->persona->nombres ?? '') . ' ' . ($u->persona->apellidos ?? ''))
                                    : ('Persona #' . $u->id_persona);
                                $nombreRol = $u->rol?->nombre_rol ?? ('Rol #' . $u->id_rol);
                                $esActivo = $u->estado_efectivo === 'Activo';
                            @endphp
                            <tr>
                                <td>{{ $u->id_usuario }}</td>
                                <td>
                                    <strong>{{ $u->nombre_usuario }}</strong>
                                    @unless ($u->clave_cifrada)
                                        <div style="font-size:0.74rem;color:#B45309;font-weight:700;">
                                            Contraseña sin cifrar (desactivado)
                                        </div>
                                    @endunless
                                </td>
                                <td>{{ $nombrePer }}</td>
                                <td>
                                    <span style="background:#EFF6FF;color:#1D4ED8;padding:4px 12px;border-radius:999px;font-size:0.8rem;font-weight:700;">
                                        {{ $nombreRol }}
                                    </span>
                                </td>
                                <td>
                                    <button
                                        type="button"
                                        wire:click="cambiarEstado({{ $u->id_usuario }})"
                                        style="border:none;border-radius:999px;padding:4px 12px;font-size:0.78rem;font-weight:800;cursor:pointer;{{ $esActivo ? 'background:#DCFCE7;color:#166534;' : 'background:#FEF3C7;color:#B45309;' }}"
                                        title="{{ $u->clave_cifrada ? 'Clic para alternar estado' : 'Contraseña no cifrada: permanece desactivado' }}"
                                    >
                                        {{ $u->estado_efectivo }}
                                    </button>
                                </td>
                                <td>
                                    <div class="crud-row-actions">
                                        <button
                                            type="button"
                                            wire:click="editar({{ $u->id_usuario }})"
                                            class="btn-row-edit"
                                        >
                                            Editar
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="eliminar({{ $u->id_usuario }})"
                                            wire:confirm="¿Eliminar este usuario?"
                                            class="btn-row-delete"
                                        >
                                            Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center;color:#64748B;">Sin registros.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>