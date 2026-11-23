<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= htmlspecialchars($titulo ?? $title ?? 'UnionDental') ?>
    </title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <!-- CSS pacientes -->
    <link
        href="/css/pacientes.css?v=7"
        rel="stylesheet"
    >

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f7fb;
            color: #1f2937;
        }

        .app {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR GLOBAL */

        .sidebar {
            width: 230px;
            min-height: 100vh;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            padding: 30px 16px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 35px;
        }

        .logo .union {
            color: #3b82f6;
        }

        .logo .dental {
            color: #1f2937;
        }

        .menu {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .menu a {
            text-decoration: none;
            color: #374151;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.2s;
        }

        .menu a:hover {
            background: #eff6ff;
            color: #2563eb;
        }

        .menu a.active {
            background: #dbeafe;
            color: #2563eb;
            font-weight: 600;
        }

        .user-box {
            margin-top: auto;
            padding: 14px;
            background: #eff6ff;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .user-name {
            font-weight: 700;
            color: #1f2937;
        }

        .user-role {
            color: #6b7280;
            margin-top: 4px;
            font-size: 12px;
        }

        .logout a {
            display: block;
            text-decoration: none;
            color: #dc2626;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 14px;
        }

        .logout a:hover {
            background: #fee2e2;
        }

        /* CONTENIDO PRINCIPAL */

        .main-content {
            flex: 1;
            padding: 32px;
            overflow-y: auto;
            min-width: 0;
        }
    </style>
</head>

<body>

<div class="app">

    <?php require __DIR__ . '/layouts/sidebar.php'; ?>

    <main class="main-content">