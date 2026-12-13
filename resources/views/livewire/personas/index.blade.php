<?php

use App\Models\Persona;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public bool $menuAbierto = false;

    public ?int $editId = null;
    public string $num_documento = '';
    public string $nombres = '';
    public string $apellidos = '';
    public string $correo = '';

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
            'num_documento' => [
                'required',
                'string',
                'max:15',
                Rule::unique('persona', 'num_documento')->ignore($this->editId, 'id_persona'),
            ],
            'nombres' => ['required', 'string', 'max:50'],
            'apellidos' => ['required', 'string', 'max:50'],
            'correo' => [
                'required',
                'string',
                'email',
                'max:50',
                Rule::unique('persona', 'correo')->ignore($this->editId, 'id_persona'),
            ],
        ], [
            'num_documento.required' => 'El número de documento es obligatorio.',
            'num_documento.unique' => 'Ese número de documento ya existe.',
            'nombres.required' => 'Los nombres son obligatorios.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'correo.required' => 'El correo es obligatorio.',
            'correo.email' => 'Ingresa un correo válido.',
            'correo.unique' => 'Ese correo ya está registrado.',
        ]);

        if ($this->editId) {
            Persona::where('id_persona', $this->editId)->update($validated);
            session()->flash('status', 'Persona actualizada correctamente.');
        } else {
            Persona::create($validated);
            session()->flash('status', 'Persona registrada correctamente.');
        }

        $this->limpiar();
    }

    public function editar(int $id_persona): void
    {
        $persona = Persona::findOrFail($id_persona);
        $this->editId = $persona->id_persona;
        $this->num_documento = $persona->num_documento;
        $this->nombres = $persona->nombres;
        $this->apellidos = $persona->apellidos;
        $this->correo = $persona->correo;
        $this->resetValidation();
    }

    public function eliminar(int $id_persona): void
    {
        if (DB::table('usuario')->where('id_persona', $id_persona)->exists()) {
            session()->flash('error', 'No se puede eliminar porque esta persona tiene un usuario asociado.');
            return;
        }

        Persona::where('id_persona', $id_persona)->delete();

        if ($this->editId === $id_persona) {
            $this->limpiar();
        }

        session()->flash('status', 'Persona eliminada correctamente.');
    }

    public function limpiar(): void
    {
        $this->editId = null;
        $this->num_documento = '';
        $this->nombres = '';
        $this->apellidos = '';
        $this->correo = '';
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'usuario' => Auth::user(),
            'personas' => Persona::orderByDesc('id_persona')->get(),
        ];
    }
}; ?>

<div class="adm-page crud-page" @click.outside="$wire.set('menuAbierto', false)">
    @vite(['resources/css/dashboard-admin.css', 'resources/css/style-crud.css'])
    <link rel="stylesheet" href="https://cdn.datatables.net/1.12.1/css/jquery.dataTables.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.3/css/buttons.dataTables.min.css" />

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
            <a href="{{ route('personas.index') }}" wire:navigate class="adm-nav-link active">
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
                <span class="crud-title-badge">P</span>
                <div>
                    <h1 class="crud-title">Personas</h1>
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
            <h2 class="crud-form-heading">{{ $editId ? 'Editar persona' : 'Registrar persona' }}</h2>

            <form wire:submit="guardar">
                <div class="crud-grid-2">
                    <div class="crud-field">
                        <label for="num_documento" class="crud-label">Número de documento</label>
                        <input
                            type="text"
                            id="num_documento"
                            wire:model="num_documento"
                            maxlength="15"
                            placeholder="Ej. 1029280013"
                            class="crud-input"
                        />
                        @error('num_documento')
                            <p class="crud-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="crud-field">
                        <label for="correo" class="crud-label">Correo electrónico</label>
                        <input
                            type="email"
                            id="correo"
                            wire:model="correo"
                            maxlength="50"
                            placeholder="correo@ejemplo.com"
                            class="crud-input"
                        />
                        @error('correo')
                            <p class="crud-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="crud-field">
                        <label for="nombres" class="crud-label">Nombres</label>
                        <input
                            type="text"
                            id="nombres"
                            wire:model="nombres"
                            maxlength="50"
                            placeholder="Escribe los nombres"
                            class="crud-input"
                        />
                        @error('nombres')
                            <p class="crud-error-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="crud-field">
                        <label for="apellidos" class="crud-label">Apellidos</label>
                        <input
                            type="text"
                            id="apellidos"
                            wire:model="apellidos"
                            maxlength="50"
                            placeholder="Escribe los apellidos"
                            class="crud-input"
                        />
                        @error('apellidos')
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

        <section class="crud-table-card" wire:ignore>
            <div class="crud-table-responsive">
                <table class="crud-table data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Documento</th>
                            <th>Nombres</th>
                            <th>Apellidos</th>
                            <th>Correo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($personas as $persona)
                            <tr>
                                <td>{{ $persona->id_persona }}</td>
                                <td>{{ $persona->num_documento }}</td>
                                <td>{{ $persona->nombres }}</td>
                                <td>{{ $persona->apellidos }}</td>
                                <td>{{ $persona->correo }}</td>
                                <td>
                                    <div class="crud-row-actions">
                                        <button
                                            type="button"
                                            wire:click="editar({{ $persona->id_persona }})"
                                            class="btn-row-edit"
                                        >
                                            Editar
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="eliminar({{ $persona->id_persona }})"
                                            wire:confirm="¿Eliminar esta persona?"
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

    <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.html5.min.js"></script>
    <script>
        $(document).ready(function () {
            if (!$.fn.DataTable.isDataTable('.data-table')) {
                $('.data-table').DataTable({
                    dom: 'Bfrtip',
                    language: {
                        url: 'https://cdn.datatables.net/plug-ins/1.11.3/i18n/es_es.json'
                    },
                    pageLength: 50,
                    buttons: [
                        'excel',
                        'pdf'
                    ]
                });
            }
        });
    </script>
</div>