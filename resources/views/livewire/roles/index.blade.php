<?php

use App\Models\Rol;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;

    public ?int $editId = null;
    public string $nombre_rol = '';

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
        $validated = $this->validate([
            'nombre_rol' => [
                'required',
                'string',
                'max:50',
                Rule::unique('rol', 'nombre_rol')->ignore($this->editId, 'id_rol'),
            ],
        ], [
            'nombre_rol.required' => 'El nombre del rol es obligatorio.',
            'nombre_rol.max' => 'El nombre del rol no puede superar 50 caracteres.',
            'nombre_rol.unique' => 'Ese rol ya existe.',
        ]);

        if ($this->editId) {
            Rol::where('id_rol', $this->editId)->update($validated);
            session()->flash('status', 'Rol actualizado correctamente.');
        } else {
            Rol::create($validated);
            session()->flash('status', 'Rol creado correctamente.');
        }

        $this->limpiar();
    }

    public function editar(int $id_rol): void
    {
        $rol = Rol::findOrFail($id_rol);
        $this->editId = $rol->id_rol;
        $this->nombre_rol = $rol->nombre_rol;
        $this->resetValidation();
    }

    public function eliminar(int $id_rol): void
    {
        if (DB::table('usuario')->where('id_rol', $id_rol)->exists()) {
            session()->flash('error', 'No se puede eliminar porque hay usuarios con este rol.');
            return;
        }

        Rol::where('id_rol', $id_rol)->delete();

        if ($this->editId === $id_rol) {
            $this->limpiar();
        }

        session()->flash('status', 'Rol eliminado correctamente.');
    }

    public function limpiar(): void
    {
        $this->editId = null;
        $this->nombre_rol = '';
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'usuario' => Auth::user(),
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
            <a href="{{ route('roles.index') }}" wire:navigate class="adm-nav-link active">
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
                <span class="crud-title-badge">R</span>
                <div>
                    <h1 class="crud-title">Roles</h1>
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
            <h2 class="crud-form-heading">{{ $editId ? 'Editar rol' : 'Registrar rol' }}</h2>

            <form wire:submit="guardar" style="max-width:520px;">
                <div class="crud-field">
                    <label for="nombre_rol" class="crud-label">Nombre del rol</label>
                    <input
                        type="text"
                        id="nombre_rol"
                        wire:model="nombre_rol"
                        maxlength="50"
                        placeholder="Ej. Estudiante, Docente, Acudiente"
                        class="crud-input"
                    />
                    @error('nombre_rol')
                        <p class="crud-error-text">{{ $message }}</p>
                    @enderror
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
            <h2 class="crud-form-heading">Listado de roles</h2>

            <div class="crud-table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre del rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $rol)
                            <tr>
                                <td>{{ $rol->id_rol }}</td>
                                <td>
                                    <span style="background:#EFF6FF;color:#1D4ED8;padding:4px 12px;border-radius:999px;font-size:0.82rem;font-weight:700;">
                                        {{ $rol->nombre_rol }}
                                    </span>
                                </td>
                                <td>
                                    <div class="crud-row-actions">
                                        <button
                                            type="button"
                                            wire:click="editar({{ $rol->id_rol }})"
                                            class="btn-row-edit"
                                        >
                                            Editar
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="eliminar({{ $rol->id_rol }})"
                                            wire:confirm="¿Eliminar este rol?"
                                            class="btn-row-delete"
                                        >
                                            Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" style="text-align:center;color:#64748B;">Sin registros.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>