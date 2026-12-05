<?php
require_once 'Config/conexion.php';
echo "Conectado correctamente";
?>

<!DOCTYPE html>
<html lang = "es-MX">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Panel principal de SoftRestaurant" />
    <title>SoftRestaurant | Inicio</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="styles.css" />
  </head>
  <body>
    <header class="topbar">
      <a class="brand" href="#inicio" aria-label="SoftRestaurant, ir al inicio">
        <span class="brand-mark" aria-hidden="true">S</span>
        <span>Soft<span>Restaurant</span></span>
      </a>

      <nav class="main-nav" aria-label="Navegación principal">
        <a class="active" href="#inicio">Inicio</a>
        <a href="#actividad">Actividad</a>
        <a href="#menu">Menú</a>
      </nav>

      <button class="profile-button" type="button" aria-label="Abrir perfil">
        <span class="avatar">A</span>
        <span class="profile-name">Administración</span>
        <span class="chevron" aria-hidden="true">⌄</span>
      </button>
    </header>

    <main id="inicio" class="page-content">
      <section class="welcome-row" aria-labelledby="welcome-title">
        <div>
          <p class="eyebrow">PANEL PRINCIPAL</p>
          <h1 id="welcome-title">Buenas noches, <span>Campos</span></h1>
          <p class="welcome-copy">Aquí tienes un vistazo de lo que está pasando hoy.</p>
        </div>
        <p class="date" id="current-date">Cargando fecha…</p>
      </section>

      <section class="hero-card" aria-labelledby="summary-title">
        <div class="hero-copy">
          <p class="eyebrow light">RESUMEN DEL DÍA</p>
          <h2 id="summary-title">Todo bajo control.</h2>
          <p>Revisa tus ventas, órdenes y mesas activas de un solo vistazo.</p>
          <button class="outline-button" type="button" data-action="Ver resumen completo">Ver resumen completo <span aria-hidden="true">→</span></button>
        </div>
        <div class="hero-decoration" aria-hidden="true">
          <div class="plate">
            <span class="steam steam-one"></span>
            <span class="steam steam-two"></span>
            <span class="cloche">⌒</span>
          </div>
        </div>
      </section>

      <section class="stats-grid" aria-label="Resumen de indicadores">
        <article class="stat-card">
          <div class="stat-icon orange" aria-hidden="true">▣</div>
          <div>
            <p>Ventas de hoy</p>
            <strong>$4,820.00</strong>
            <small class="up">↗ 12% <span>vs. ayer</span></small>
          </div>
        </article>
        <article class="stat-card">
          <div class="stat-icon peach" aria-hidden="true">⌁</div>
          <div>
            <p>Órdenes activas</p>
            <strong>12</strong>
            <small>3 por preparar</small>
          </div>
        </article>
        <article class="stat-card">
          <div class="stat-icon dark" aria-hidden="true">◉</div>
          <div>
            <p>Mesas ocupadas</p>
            <strong>8 <span>/ 14</span></strong>
            <small>6 disponibles</small>
          </div>
        </article>
      </section>

      <section class="actions-section" aria-labelledby="actions-title">
        <div class="section-heading">
          <div>
            <p class="eyebrow">OPERACIÓN RÁPIDA</p>
            <h2 id="actions-title">¿Qué quieres hacer?</h2>
          </div>
          <span class="heading-accent" aria-hidden="true"></span>
        </div>
        <div class="action-grid">
          <button class="action-card featured" type="button" data-action="Nueva orden">
            <span class="action-icon" aria-hidden="true">+</span>
            <span><strong>Nueva orden</strong><small>Registra una venta</small></span>
            <span class="arrow" aria-hidden="true">→</span>
          </button>
          <button class="action-card" type="button" data-action="Ver mesas">
            <span class="action-icon" aria-hidden="true">⌘</span>
            <span><strong>Ver mesas</strong><small>Consulta la disponibilidad</small></span>
            <span class="arrow" aria-hidden="true">→</span>
          </button>
          <button class="action-card" type="button" data-action="Consultar menú">
            <span class="action-icon" aria-hidden="true">≡</span>
            <span><strong>Consultar menú</strong><small>Platillos y categorías</small></span>
            <span class="arrow" aria-hidden="true">→</span>
          </button>
          <button class="action-card" type="button" data-action="Abrir caja">
            <span class="action-icon" aria-hidden="true">$</span>
            <span><strong>Abrir caja</strong><small>Revisa el corte del día</small></span>
            <span class="arrow" aria-hidden="true">→</span>
          </button>
        </div>
      </section>

      <section id="actividad" class="activity-section" aria-labelledby="activity-title">
        <div class="section-heading activity-heading">
          <div>
            <p class="eyebrow">EN TIEMPO REAL</p>
            <h2 id="activity-title">Actividad reciente</h2>
          </div>
          <button class="text-button" type="button" data-action="Ver toda la actividad">Ver todo →</button>
        </div>
        <div class="activity-card">
          <div class="activity-item">
            <span class="activity-icon done" aria-hidden="true">✓</span>
            <div><strong>Orden #1042 completada</strong><p>Mesa 4 · $385.00</p></div>
            <time>Hace 4 min</time>
          </div>
          <div class="activity-item">
            <span class="activity-icon order" aria-hidden="true">+</span>
            <div><strong>Nueva orden en mesa 7</strong><p>2 platillos · En preparación</p></div>
            <time>Hace 9 min</time>
          </div>
          <div class="activity-item">
            <span class="activity-icon cash" aria-hidden="true">$</span>
            <div><strong>Pago registrado</strong><p>Orden #1040 · Tarjeta</p></div>
            <time>Hace 15 min</time>
          </div>
        </div>
      </section>
    </main>

    <div class="toast" role="status" aria-live="polite"></div>
    <script src="script.js"></script>
  </body>
</html>
