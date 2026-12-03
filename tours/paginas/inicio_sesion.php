<?php
require_once __DIR__ . '/../configuracion/seguridad_sesion.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: panel_administracion.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
    } else {
        $email = isset($_POST['email']) && is_string($_POST['email'])
            ? trim($_POST['email'])
            : '';
        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? $_POST['password']
            : '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Escribe un correo válido y tu contraseña.';
        } else {
            $statement = get_pdo()->prepare(
                'SELECT id, nombre, contrasena FROM usuarios WHERE correo = :correo LIMIT 1'
            );
            $statement->execute(['correo' => $email]);
            $admin = $statement->fetch();

            if ($admin && password_verify($password, $admin['contrasena'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_name'] = $admin['nombre'];
                header('Location: panel_administracion.php');
                exit;
            }

            $error = 'El correo o la contraseña no son correctos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Inicia sesión en Tours para administrar turistas, visitas y guías.">
    <title>Iniciar sesión | Tours</title>
    <link rel="stylesheet" href="../recursos/estilos.css">
</head>
<body>
    <main class="page">
        <section class="welcome" aria-label="Bienvenida">
            <a class="brand" href="inicio_sesion.php" aria-label="Tours, inicio">
                <span class="brand-mark" aria-hidden="true">T</span>
                <span>Tours</span>
            </a>
            <div class="welcome-copy">
                <p class="eyebrow">Administración de tours</p>
                <h1>Tu próximo destino empieza aquí.</h1>
                <p>Administra turistas, lugares por visitar y guías desde un solo lugar.</p>
            </div>
            <div class="travel-art" aria-hidden="true">
                <span class="sun"></span>
                <span class="mountain mountain-back"></span>
                <span class="mountain mountain-front"></span>
                <span class="art-label">Tours<br><strong>por descubrir</strong></span>
            </div>
            <p class="welcome-footer">Panel de administración</p>
        </section>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-card">
                <p class="eyebrow">Acceso de administrador</p>
                <h2 id="login-title">Iniciar sesión</h2>
                <p class="intro">Ingresa con tu cuenta de administrador.</p>

                <?php if ($error !== ''): ?>
                    <p class="notice notice-error" role="alert"><?= h($error) ?></p>
                <?php endif; ?>

                <form method="post" action="inicio_sesion.php">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" placeholder="tucorreo@ejemplo.com" autocomplete="username" required>

                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" placeholder="Ingresa tu contraseña" autocomplete="current-password" required>

                    <button class="button button-primary" type="submit">Iniciar sesión</button>
                </form>

                <div class="divider"><span>Primer uso</span></div>
                <a class="button button-secondary" href="crear_administrador.php">Configurar administrador</a>
            </div>
            <p class="panel-footer">© <?= date('Y') ?> Tours. Acceso privado.</p>
        </section>
    </main>
</body>
</html>
