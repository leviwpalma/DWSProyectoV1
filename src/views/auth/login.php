<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - UnionDental</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 55%, #e0f2fe 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #0f172a;
        }
        .login-card {
            width: 100%;
            max-width: 410px;
            background: #ffffff;
            padding: 36px 32px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
        }
        .brand-header {
            text-align: center;
            margin-bottom: 26px;
        }
        .brand-logo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }
        .brand-title {
            font-size: 26px;
            font-weight: 700;
            color: #2563eb;
            margin: 0;
            letter-spacing: -0.02em;
        }
        .brand-title span {
            color: #0f172a;
        }
        .brand-subtitle {
            margin: 6px 0 0;
            font-size: 13.5px;
            color: #64748b;
        }
        .form-group {
            margin-bottom: 16px;
        }
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        input {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-size: 14px;
            color: #0f172a;
            background: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .btn-submit {
            width: 100%;
            padding: 12px;
            margin-top: 6px;
            border: none;
            border-radius: 9px;
            background: linear-gradient(135deg, #2563eb 0%, #0284c7 100%);
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.15s ease, transform 0.1s ease;
        }
        .btn-submit:hover {
            opacity: 0.94;
        }
        .btn-submit:active {
            transform: scale(0.99);
        }
        .error {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 13px;
            text-align: center;
        }
        .footer-note {
            text-align: center;
            margin-top: 22px;
            font-size: 12px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="brand-header">
            <div class="brand-logo">
                <svg width="54" height="54" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <defs>
                        <linearGradient id="udLoginGrad" x1="4" y1="4" x2="36" y2="36" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#2563eb"/>
                            <stop offset="100%" stop-color="#0ea5e9"/>
                        </linearGradient>
                    </defs>
                    <rect width="40" height="40" rx="12" fill="url(#udLoginGrad)"/>
                    <path d="M13.5 11.5C11.2 11.5 9.5 13.4 9.8 15.8C10.3 19.6 11.4 26.8 14.1 28.4C15.5 29.2 16.8 27.6 17.6 24.8C18.2 22.8 19.1 22.1 20 22.1C20.9 22.1 21.8 22.8 22.4 24.8C23.2 27.6 24.5 29.2 25.9 28.4C28.6 26.8 29.7 19.6 30.2 15.8C30.5 13.4 28.8 11.5 26.5 11.5C24.4 11.5 22.5 12.6 20 12.6C17.5 12.6 15.6 11.5 13.5 11.5Z" fill="#ffffff"/>
                    <path d="M14.5 17.5C16.2 19.4 23.8 19.4 25.5 17.5" stroke="#0ea5e9" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
            </div>
            <h1 class="brand-title">Union<span>Dental</span></h1>
            <p class="brand-subtitle">Plataforma de Gestión Clínica y Odontológica</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="?url=auth/autenticar">
            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" placeholder="usuario@uniondental.com" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-submit">Ingresar al Sistema</button>
        </form>

        <div class="footer-note">
            Cuidando cada sonrisa &bull; Acceso autorizado
        </div>
    </div>
</body>
</html>