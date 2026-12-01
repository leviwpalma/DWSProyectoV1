<?php
$rolSesion = $_SESSION['usuario']['rol'] ?? '';
$urlActual = $_GET['url'] ?? 'home/index';
?>
<header class="mobile-topbar">
    <div class="logo">
        <span class="union">Union</span><span class="dental">Dental</span>
    </div>
    <button type="button" class="btn-menu-toggle" id="btnToggleSidebar" aria-label="Abrir menú">
        Menú
    </button>
</header>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="appSidebar">
    <div class="logo">
        <span class="union">Union</span><span class="dental">Dental</span>
    </div>

    <nav class="menu">
        <a href="?url=home/index" class="<?= str_starts_with($urlActual, 'home') ? 'active' : '' ?>">
            Inicio
        </a>

        <?php if ($rolSesion === 'Administrador'): ?>
            <a href="?url=personal/index" class="<?= str_starts_with($urlActual, 'personal') ? 'active' : '' ?>">
                Personal
            </a>
        <?php endif; ?>

        <a href="?url=medicos/horarios" class="<?= str_contains($urlActual, 'horarios') ? 'active' : '' ?>">
            Disponibilidad
        </a>

        <a href="?url=citas/index" class="<?= (str_starts_with($urlActual, 'citas') || str_starts_with($urlActual, 'consultas')) ? 'active' : '' ?>">
            Calendario
        </a>

        <a href="?url=pacientes/index" class="<?= str_starts_with($urlActual, 'pacientes') ? 'active' : '' ?>">
            Pacientes
        </a>

        <?php if ($rolSesion === 'Administrador'): ?>
            <a href="?url=servicio/index" class="<?= str_starts_with($urlActual, 'servicio') ? 'active' : '' ?>">
                Servicios
            </a>
        <?php endif; ?>

        <a href="?url=configuracion/index" class="<?= str_starts_with($urlActual, 'configuracion') ? 'active' : '' ?>">
            Configuración
        </a>
    </nav>

    <?php if (!empty($_SESSION['usuario'])): ?>
        <div class="user-box">
            <div class="user-name">
                <?= htmlspecialchars($_SESSION['usuario']['nombre'] . ' ' . $_SESSION['usuario']['apellido']) ?>
            </div>
            <div class="user-role">
                <?= htmlspecialchars($_SESSION['usuario']['rol']) ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="logout">
        <a href="?url=auth/logout">Cerrar sesión</a>
    </div>
</aside>

<script>
(function () {
    const btn = document.getElementById('btnToggleSidebar');
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (btn && sidebar && overlay) {
        btn.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        });
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
        });
    }
})();
</script>