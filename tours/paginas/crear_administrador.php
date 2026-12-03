<?php
require_once __DIR__ . '/../configuracion/seguridad_sesion.php';

$isLocalRequest = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (!$isLocalRequest) {
    http_response_code(403);
    exit('La configuración inicial solo se permite desde este equipo.');
}

$adminCount = (int) get_pdo()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
$error = '';
$isConfigured = $adminCount > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isConfigured) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
    } else {
        $name = isset($_POST['nombre']) && is_string($_POST['nombre'])
            ? trim($_POST['nombre'])
            : '';
        $email = isset($_POST['email']) && is_string($_POST['email'])
            ? trim($_POST['email'])
            : '';
        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? $_POST['password']
            : '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Escribe tu nombre y un correo válido.';
        } elseif (strlen($password) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } else {
            $statement = get_pdo()->prepare(
                'INSERT INTO usuarios (nombre, correo, contrasena)
                VALUES (:nombre, :correo, :contrasena)'
            );
            $statement->execute([
                'nombre' => $name,
                'correo' => $email,
                'contrasena' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) get_pdo()->lastInsertId();
            $_SESSION['admin_name'] = $name;
            header('Location: panel_administracion.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar administrador | Tours</title>
    <link rel="stylesheet" href="../recursos/estilos.css">
</head>
<body class="setup-page">
    <main class="setup-card">
        <a class="brand brand-dark" href="inicio_sesion.php">
            <span class="brand-mark" aria-hidden="true">T</span>
            <span>Tours</span>
        </a>

        <?php if ($isConfigured): ?>
            <p class="eyebrow">Configuración completa</p>
            <h1>Ya existe un administrador</h1>
            <p class="intro">Por seguridad, no se permite crear otra cuenta desde esta página.</p>
            <a class="button button-primary" href="inicio_sesion.php">Ir a iniciar sesión</a>
        <?php else: ?>
            <p class="eyebrow">Primer uso</p>
            <h1>Crear administrador</h1>
            <p class="intro">Esta cuenta tendrá acceso a los registros de turistas, visitas y guías.</p>

            <?php if ($error !== ''): ?>
                <p class="notice notice-error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>

            <form method="post" action="crear_administrador.php">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <label for="nombre">Nombre</label>
                <input id="nombre" name="nombre" type="text" maxlength="80" autocomplete="name" required>

                <label for="email">Correo electrónico</label>
                <input id="email" name="email" type="email" maxlength="150" autocomplete="email" required>

                <label for="password">Contraseña (mínimo 8 caracteres)</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>

                <button class="button button-primary" type="submit">Crear cuenta de administrador</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
