<?php
$rolSesion = $_SESSION['usuario']['rol'] ?? '';
$urlActual = $_GET['url'] ?? 'home/index';

$logoSvg = '
<svg width="32" height="32" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex-shrink: 0;">
    <rect width="40" height="40" rx="11" fill="#2563eb"/>
    <path d="M13.5 11.5C11.2 11.5 9.5 13.4 9.8 15.8C10.3 19.6 11.4 26.8 14.1 28.4C15.5 29.2 16.8 27.6 17.6 24.8C18.2 22.8 19.1 22.1 20 22.1C20.9 22.1 21.8 22.8 22.4 24.8C23.2 27.6 24.5 29.2 25.9 28.4C28.6 26.8 29.7 19.6 30.2 15.8C30.5 13.4 28.8 11.5 26.5 11.5C24.4 11.5 22.5 12.6 20 12.6C17.5 12.6 15.6 11.5 13.5 11.5Z" fill="#ffffff"/>
    <path d="M14.5 17.5C16.2 19.4 23.8 19.4 25.5 17.5" stroke="#0ea5e9" stroke-width="2.2" stroke-linecap="round"/>
</svg>';
?>
<header class="mobile-topbar">
    <div class="logo" style="display: flex; align-items: center; gap: 10px; margin-bottom: 0;">
        <?= $logoSvg ?>
        <span><span class="union">Union</span><span class="dental">Dental</span></span>
    </div>
    <button type="button" class="btn-menu-toggle" id="btnToggleSidebar" aria-label="Abrir menú">
        Menú
    </button>
</header>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="appSidebar">
    <div class="logo" style="display: flex; align-items: center; gap: 10px;">
        <?= $logoSvg ?>
        <span><span class="union">Union</span><span class="dental">Dental</span></span>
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