<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EDUGAMESKIDS - Dashboard</title>
    @vite(['resources/css/style-dashboardEst.css', 'resources/js/app.js'])
</head>
<body>
    @php
        $usuario = auth()->user();
        $nombreMostrar = $usuario?->name ?: ($usuario?->nombre_usuario ?: 'Explorador');
        $iniciales = strtoupper(mb_substr(trim($nombreMostrar), 0, 2));
    @endphp

    <div class="dashboard-page">

        <!-- BARRA DE NAVEGACIÓN SUPERIOR -->
        <header class="navbar">
            <a href="{{ route('dashboard') }}" wire:navigate class="brand-link" aria-label="EduGames Kids inicio">
                <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids" class="brand-logo">
            </a>

            <nav class="nav-menu" aria-label="Navegación principal">
                <a href="{{ route('dashboard') }}" wire:navigate class="nav-item active" aria-current="page">🏠 Inicio</a>
                <a href="#" class="nav-item">📘 Actividades</a>
                <a href="#" class="nav-item">🏆 Mis logros</a>
            </nav>

            <div class="header-right">
                <a href="{{ route('roles.index') }}" wire:navigate class="admin-link">Roles</a>
                <a href="{{ route('personas.index') }}" wire:navigate class="admin-link">Personas</a>

                <div class="user-pill">
                    <span class="user-avatar-circle">{{ $iniciales }}</span>
                    <span class="user-pill-name">{{ $nombreMostrar }}</span>
                </div>
            </div>
        </header>

        <!-- CONTENIDO PRINCIPAL DEL DASHBOARD -->
        <main class="dash-wrapper">

            <!-- SECCIÓN SUPERIOR: BANNER NARANJA + PROGRESO Y PUNTOS -->
            <section class="top-section">
                <article class="welcome-banner">
                    <img src="{{ asset('assets/img/Trofeo.png') }}" alt="Trofeo EduGames Kids" class="trophy-img">
                    <h1 class="welcome-title">¡Hola, {{ $nombreMostrar }}!</h1>
                    <p class="welcome-subtitle">¡Vas genial! Sigue aprendiendo para desbloquear nuevas recompensas.</p>
                    <div class="role-chip">
                        <span>☆</span>
                        <span>Explorador curioso</span>
                    </div>
                </article>

                <div class="right-stats">
                    <article class="adventure-card">
                        <div class="adventure-top">
                            <h2>Tu aventura de hoy</h2>
                            <span class="percent-badge">✓ 64%</span>
                        </div>
                        <p class="level-text">Nivel 4 · Explorador curioso</p>
                        <div class="progress-track">
                            <div class="progress-fill-green" style="width: 64%;"></div>
                        </div>
                        <button type="button" class="btn-continue">Continuar</button>
                        <p class="adventure-note">Sigue avanzando para desbloquear más misiones.</p>
                    </article>

                    <article class="points-card">
                        <div class="points-top">
                            <span class="points-star">⭐</span>
                            <span class="points-value">240 puntos</span>
                        </div>
                        <div class="next-level-chip">
                            <span>☆</span>
                            <span>+60 para subir de nivel</span>
                        </div>
                        <p class="points-sub">¡Solo faltan 60 para el próximo nivel!</p>
                        <div class="progress-track">
                            <div class="progress-fill-orange" style="width: 80%;"></div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- SECCIÓN ELIGE TU PRÓXIMA MISIÓN -->
            <section class="missions-section">
                <h2 class="missions-title">Elige tu próxima misión</h2>

                <div class="missions-grid">
                    <article class="mission-card">
                        <div class="mission-left">
                            <span class="mission-badge badge-blue">÷</span>
                            <span class="mission-tag tag-nuevo">✓ Nuevo</span>
                        </div>
                        <div class="mission-body">
                            <h3>Reto matemático</h3>
                            <p>10 preguntas · 5 min</p>
                        </div>
                    </article>

                    <article class="mission-card purple-card">
                        <div class="mission-left">
                            <span class="mission-badge badge-purple">Aa</span>
                            <span class="mission-tag tag-divertido">🏷️ Divertido</span>
                        </div>
                        <div class="mission-body">
                            <h3>Palabras mágicas</h3>
                            <p>Aprende vocabulario</p>
                        </div>
                    </article>

                    <article class="mission-card green-card">
                        <div class="mission-left">
                            <span class="mission-badge badge-green">✦</span>
                            <span class="mission-tag tag-ciencia">🧪 Ciencia</span>
                        </div>
                        <div class="mission-body">
                            <h3>Pequeños científicos</h3>
                            <p>Descubre y responde</p>
                        </div>
                    </article>

                    <article class="mission-card orange-card">
                        <div class="mission-left">
                            <span class="mission-badge badge-orange">★</span>
                            <span class="mission-tag tag-coleccion">⭐ Colección</span>
                        </div>
                        <div class="mission-body">
                            <h3>Mi colección</h3>
                            <p>3 insignias obtenidas</p>
                        </div>
                    </article>
                </div>
            </section>

        </main>
    </div>
</body>
</html>