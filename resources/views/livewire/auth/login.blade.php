<?php

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    #[Validate('required|string')]
    public string $nombre_usuario = '';

    #[Validate('required|string')]
    public string $contrasena = '';

    public bool $remember = false;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->ensureIsNotRateLimited();

        if (! Auth::attempt([
            'nombre_usuario' => $this->nombre_usuario,
            'password' => $this->contrasena,
            'estado' => 'Activo',
        ], $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'nombre_usuario' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'nombre_usuario' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->nombre_usuario).'|'.request()->ip());
    }
}; ?>

<div class="login-page">
    @vite(['resources/css/style-login.css'])

    <header class="navbar">
        <a href="{{ url('/') }}" class="brand-link">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids" class="brand-logo">
        </a>

        <nav class="nav-menu">
            <a href="{{ url('/') }}" class="nav-link-pill">Inicio</a>
            @if (Route::has('register'))
                <a href="{{ route('register') }}" wire:navigate class="nav-register-pill">Registrarse</a>
            @endif
        </nav>
    </header>

    <main class="login-wrapper">
        <div class="login-grid">
            <section class="login-left">
                <div class="top-badge-pill">
                    <span>✨</span>
                    <span>¡Vuelve a tu aventura!</span>
                </div>

                <div class="hero-login-card">
                    <h1>¡Qué bueno verte de nuevo!</h1>
                    <p>Inicia sesión para continuar tu aventura, jugar y desbloquear nuevas insignias.</p>
                    <img src="{{ asset('assets/img/cohete.png') }}" alt="Cohete EduGames Kids" class="login-rocket">
                </div>

                <div class="access-note-card">
                    <strong>Acceso a la plataforma</strong>
                    <span>Continúa tu aventura, descubre actividades y consulta tus logros.</span>
                </div>
            </section>

            <section class="login-form-card">
                <div class="login-form-header">
                    <h2>Entrar a EduGames Kids</h2>
                </div>

                @if (session('status'))
                    <div class="status-msg">{{ session('status') }}</div>
                @endif

                <form class="login-form" wire:submit="login">
                    <div class="form-group">
                        <label for="nombre_usuario" class="form-label">Usuario</label>
                        <input
                            type="text"
                            id="nombre_usuario"
                            name="nombre_usuario"
                            wire:model="nombre_usuario"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Tu Usuario"
                            class="form-input"
                        />
                        @error('nombre_usuario')
                            <span class="error-msg">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="contrasena" class="form-label">Contraseña</label>
                        <input
                            type="password"
                            id="contrasena"
                            name="contrasena"
                            wire:model="contrasena"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••••••"
                            class="form-input"
                        />
                        @error('contrasena')
                            <span class="error-msg">{{ $message }}</span>
                        @enderror
                    </div>

                    <label class="remember-row">
                        <input type="checkbox" wire:model="remember">
                        <span>Recordarme</span>
                    </label>

                    <button type="submit" class="btn-login-submit">
                        <span>Iniciar sesión</span>
                        <span>→</span>
                    </button>

                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" wire:navigate class="register-footer-link">
                            ¿Aún no tienes cuenta? Regístrate aquí
                        </a>
                    @endif
                </form>
            </section>
        </div>
    </main>
</div>