<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduGames Kids - ¡Aprender puede ser una aventura!</title>
    @vite(['resources/css/style-index.css'])
</head>
<body>

    <header class="navbar">
        <a href="{{ url('/') }}" class="brand-link">
            <img src="{{ asset('assets/img/EduGames Kids.png') }}" alt="EduGames Kids" class="brand-logo">
        </a>

        <nav class="nav-menu">
            @if (Route::has('login'))
                <a href="{{ route('login') }}" class="nav-login">Iniciar sesión</a>
            @endif
            @if (Route::has('register'))
                <a href="{{ route('register') }}" class="nav-register">Registrarse</a>
            @endif
        </nav>
    </header>

    <main class="page-wrapper">
        <div class="top-grid">
            <section class="hero-card">
                <div class="rocket-box">
                    <img src="{{ asset('assets/img/cohete.png') }}" alt="Cohete EduGames Kids" class="rocket-img">
                </div>
                <span class="hero-badge">✨ ¡Aprender puede ser una aventura!</span>
                <h1>¡Hola, explorador!</h1>
                <p>Tu próxima aventura está a un clic. Completa juegos y desbloquea insignias.</p>
                <a href="{{ route('login') }}" class="hero-cta">Comenzar a jugar →</a>
            </section>

            <aside class="side-panel">
                <div class="side-highlight">
                    <div class="side-top-row">
                        <img src="{{ asset('assets/img/edm.png') }}" alt="EDU" class="eg-avatar">
                        <span class="insignias-pill">☆ Insignias</span>
                    </div>
                    <h2>¡Aprender puede ser una aventura!</h2>
                    <p>Juega, supera retos y gana recompensas mientras aprendes.</p>
                    <div class="side-actions">
                        <a href="{{ route('login') }}">⌄ ¡A jugar!</a>
                        <a href="{{ route('login') }}">Ver más</a>
                    </div>
                </div>

                <div class="chip-row">
                    <span class="chip-orange">✨ Nuevos retos</span>
                    <span class="chip-blue">☆ Insignias</span>
                </div>

                <div class="mini-tiles">
                    <span class="mini-tile tile-yellow">✦</span>
                    <span class="mini-tile tile-orange">★</span>
                    <span class="mini-tile tile-purple">Aa</span>
                </div>
            </aside>
        </div>

        <section class="activities-section">
            <div class="activities-header">
                <h2>Explora tus actividades</h2>
                <span class="categories-count">✨ 4 categorías</span>
            </div>

            <div class="categories-grid">
                <article class="cat-card">
                    <div class="cat-top">
                        <span class="cat-badge cat-blue">÷</span>
                        <a href="{{ route('login') }}" class="play-pill">☆ ¡A jugar!</a>
                    </div>
                    <h3>Matemáticas</h3>
                    <p>Resuelve y suma puntos</p>
                </article>

                <article class="cat-card purple-border">
                    <div class="cat-top">
                        <span class="cat-badge cat-orange">Aa</span>
                        <a href="{{ route('login') }}" class="play-pill">☆ ¡A jugar!</a>
                    </div>
                    <h3>Lectura</h3>
                    <p>Descubre nuevas historias</p>
                </article>

                <article class="cat-card green-border">
                    <div class="cat-top">
                        <span class="cat-badge cat-green">✦</span>
                        <a href="{{ route('login') }}" class="play-pill">☆ ¡A jugar!</a>
                    </div>
                    <h3>Ciencias</h3>
                    <p>Explora cómo funciona el mundo</p>
                </article>

                <article class="cat-card">
                    <div class="cat-top">
                        <span class="cat-badge cat-purple">★</span>
                        <a href="{{ route('login') }}" class="play-pill">☆ ¡A jugar!</a>
                    </div>
                    <h3>Retos diarios</h3>
                    <p>¡Completa tu misión!</p>
                </article>
            </div>
        </section>
    </main>

</body>
</html>