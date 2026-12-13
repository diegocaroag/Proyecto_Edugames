<?php

use App\Models\Persona;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $name = '';
    public string $tipo_documento = 'CC';
    public string $cc = '';
    public string $nombre_usuario = '';
    public string $email = '';
    public int $id_rol = 1;
    public string $especialidad = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function updatedIdRol(int $value): void
    {
        if ($value !== 2) {
            $this->especialidad = '';
            $this->resetErrorBag('especialidad');
        }
    }

    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'tipo_documento' => ['required', 'string', 'in:CC,TI,CE,PPT'],
            'cc' => ['required', 'string', 'max:20', 'unique:persona,num_documento'],
            'nombre_usuario' => ['required', 'string', 'max:255', 'unique:usuario,nombre_usuario'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:persona,correo'],
            'id_rol' => ['required', 'integer', Rule::in([1, 2, 3])],
            'especialidad' => [
                Rule::requiredIf(fn () => (int) $this->id_rol === 2),
                'nullable',
                'string',
                Rule::in(['Matemáticas', 'Lectura', 'Ciencias']),
            ],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ], [
            'cc.required' => 'El número de documento es obligatorio.',
            'cc.unique' => 'Este número de documento ya está registrado.',
            'nombre_usuario.unique' => 'Este nombre de usuario ya está en uso.',
            'email.unique' => 'Este correo electrónico ya está registrado.',
            'id_rol.in' => 'Selecciona un tipo de cuenta válido.',
            'especialidad.required' => 'Selecciona tu especialidad como docente.',
            'especialidad.in' => 'Selecciona una especialidad válida.',
        ]);

        $partesNombre = preg_split('/\s+/', trim($validated['name']), 2);
        $nombres = $partesNombre[0] ?? $validated['name'];
        $apellidos = $partesNombre[1] ?? '';

        $user = DB::transaction(function () use ($validated, $nombres, $apellidos) {
            $persona = Persona::create([
                'num_documento' => $validated['cc'],
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'correo' => $validated['email'],
            ]);

            return User::create([
                'id_persona' => $persona->id_persona,
                'id_rol' => (int) $validated['id_rol'],
                'nombre_usuario' => $validated['nombre_usuario'],
                'contrasena' => $validated['password'],
                'estado' => 'Activo',
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        $this->redirectIntended(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="register-page rol-tema-{{ $id_rol }}">
    @vite(['resources/css/style-registro.css'])

    <header class="navbar">
        <a href="{{ url('/') }}" class="brand-link">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids" class="brand-logo">
        </a>

        @if (Route::has('login'))
            <div class="nav-auth">
                <span class="nav-auth-text">¿Ya tienes una cuenta?</span>
                <a href="{{ route('login') }}" wire:navigate class="btn-login-pill">Iniciar sesión</a>
            </div>
        @endif
    </header>

    <main class="register-wrapper">
        <div class="register-grid">
            <section class="promo-card">
                <span class="promo-pill">✨ Nueva cuenta</span>
                <h1>¡Acompaña cada descubrimiento!</h1>
                <p>Crea tu cuenta para seguir el progreso, celebrar logros y disfrutar la aventura.</p>
                <img src="{{ asset('assets/img/cohete.png') }}" alt="Cohete EduGames Kids" class="promo-rocket">
            </section>

            <section class="form-card">
                <div class="form-header">
                    <h2>Crear cuenta</h2>
                    <p>Completa tus datos para comenzar en la plataforma.</p>
                </div>

                <form wire:submit="register">
                    <div class="form-group rol-block">
                        <div class="rol-selector-wrap">
                            <label for="id_rol">Tipo de cuenta</label>
                            <span class="rol-badge">
                                @if ($id_rol === 2)
                                    Modo Docente
                                @elseif ($id_rol === 3)
                                    Modo Acudiente
                                @else
                                    Modo Estudiante
                                @endif
                            </span>
                        </div>
                        <select id="id_rol" name="id_rol" wire:model.live="id_rol" class="form-control rol-select">
                            <option value="1">Soy Estudiante</option>
                            <option value="2">Soy Docente</option>
                            <option value="3">Soy Acudiente</option>
                        </select>
                        @error('id_rol') <span class="error-msg">{{ $message }}</span> @enderror
                    </div>

                    @if ($id_rol === 2)
                        <div class="form-group rol-block">
                            <label for="especialidad">Especialidad (solo una)</label>
                            <select id="especialidad" name="especialidad" wire:model="especialidad" class="form-control rol-select">
                                <option value="">Selecciona una especialidad</option>
                                <option value="Matemáticas">Matemáticas</option>
                                <option value="Español">Español</option>
                                <option value="Ingles">Ingles</option>
                                <option value="Ciencias">Ciencias</option>
                            </select>
                            @error('especialidad') <span class="error-msg">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="name">Nombre completo</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                wire:model="name"
                                required
                                autofocus
                                autocomplete="name"
                                class="form-control"
                                placeholder="Escribe tu nombre completo"
                            >
                            @error('name') <span class="error-msg">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group">
                            <label for="nombre_usuario">Nombre de usuario</label>
                            <input
                                id="nombre_usuario"
                                name="nombre_usuario"
                                type="text"
                                wire:model="nombre_usuario"
                                required
                                autocomplete="username"
                                class="form-control"
                                placeholder="tu_usuario"
                            >
                            @error('nombre_usuario') <span class="error-msg">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="doc-row">
                            <div class="form-group">
                                <label for="tipo_documento">Tipo</label>
                                <select id="tipo_documento" name="tipo_documento" wire:model="tipo_documento" class="form-control">
                                    <option value="CC">CC</option>
                                    <option value="TI">TI</option>
                                    <option value="CE">CE</option>
                                    <option value="PPT">PPT</option>
                                </select>
                                @error('tipo_documento') <span class="error-msg">{{ $message }}</span> @enderror
                            </div>

                            <div class="form-group">
                                <label for="cc">Número de documento</label>
                                <input
                                    id="cc"
                                    name="cc"
                                    type="text"
                                    wire:model="cc"
                                    required
                                    class="form-control"
                                    placeholder="Ej. 12345678"
                                >
                                @error('cc') <span class="error-msg">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Correo electrónico</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                wire:model="email"
                                required
                                autocomplete="email"
                                class="form-control"
                                placeholder="nombre@correo.com"
                            >
                            @error('email') <span class="error-msg">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="password">Contraseña</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                wire:model="password"
                                required
                                autocomplete="new-password"
                                class="form-control"
                                placeholder="Crea una contraseña"
                            >
                            @error('password') <span class="error-msg">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group">
                            <label for="password_confirmation">Confirmar contraseña</label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                wire:model="password_confirmation"
                                required
                                autocomplete="new-password"
                                class="form-control"
                                placeholder="Repite la contraseña"
                            >
                            @error('password_confirmation') <span class="error-msg">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Crear cuenta</button>
                </form>
            </section>
        </div>
    </main>
</div>