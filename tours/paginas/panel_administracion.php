<?php
require_once __DIR__ . '/../configuracion/seguridad_sesion.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: inicio_sesion.php');
    exit;
}

$tables = require __DIR__ . '/../configuracion/estructura_tablas.php';

$records = [];
foreach ($tables as $tableKey => $config) {
    $statement = get_pdo()->query("SELECT * FROM `{$config['table']}`");
    $records[$tableKey] = $statement->fetchAll();
}

$flashMessage = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

$columnLabels = [
    'id' => 'ID',
    'nombre' => 'Nombre',
    'apellido' => 'Apellido',
    'correo' => 'Correo',
    'telefono' => 'Teléfono',
    'fecha_registtro' => 'Fecha de registro',
    'turista_id' => 'ID del turista',
    'nombre_lugar' => 'Lugar',
    'descripcion' => 'Descripción',
    'dirs' => 'Dirección',
    'fecha' => 'Fecha',
    'hora_inicio' => 'Hora de inicio',
    'hora_fin' => 'Hora de fin',
    'guia_id' => 'ID del guía',
    'precio' => 'Precio',
    'estado' => 'Estado',
    'idiomas' => 'Idiomas',
    'disponible' => 'Disponible',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de administración | Tours</title>
    <link rel="stylesheet" href="../recursos/estilos.css">
</head>
<body class="dashboard-page">
    <header class="dashboard-header">
        <a class="brand brand-dark" href="panel_administracion.php">
            <span class="brand-mark" aria-hidden="true">T</span>
            <span>Tours</span>
        </a>
        <div class="admin-actions">
            <span>Hola, <?= h((string) ($_SESSION['admin_name'] ?? 'administrador')) ?></span>
            <form method="post" action="cerrar_sesion.php">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <button class="button button-small button-secondary" type="submit">Cerrar sesión</button>
            </form>
        </div>
    </header>

    <main class="dashboard-main">
        <div class="dashboard-title">
            <p class="eyebrow">Panel de administración</p>
            <h1>Registros de Tours</h1>
            <p>Agrega, consulta, edita o elimina los registros de tus tablas.</p>
        </div>

        <?php if ($flashMessage !== ''): ?>
            <p class="notice" role="status"><?= h((string) $flashMessage) ?></p>
        <?php endif; ?>

        <div class="table-grid">
            <?php foreach ($records as $tableKey => $rows): ?>
                <?php $title = $tables[$tableKey]['title']; ?>
                <section class="data-card" aria-labelledby="table-<?= h($tableKey) ?>">
                    <div class="data-card-heading">
                        <h2 id="table-<?= h($tableKey) ?>"><?= h($title) ?></h2>
                        <span class="record-count"><?= count($rows) ?> registros</span>
                        <a class="button button-small button-primary button-link" href="gestionar_registros.php?table=<?= h($tableKey) ?>">Agregar</a>
                    </div>

                    <?php if ($rows === []): ?>
                        <p class="empty-state">Todavía no hay registros en esta tabla.</p>
                    <?php else: ?>
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <?php foreach (array_keys($rows[0]) as $column): ?>
                                            <?php $label = $columnLabels[$column] ?? ucfirst(str_replace('_', ' ', $column)); ?>
                                            <th scope="col"><?= h($label) ?></th>
                                        <?php endforeach; ?>
                                        <th scope="col">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <tr>
                                            <?php foreach ($row as $value): ?>
                                                <td><?= $value === null ? '—' : h((string) $value) ?></td>
                                            <?php endforeach; ?>
                                            <td>
                                                <div class="row-actions">
                                                    <a class="button button-small button-secondary button-link" href="gestionar_registros.php?table=<?= h($tableKey) ?>&amp;id=<?= (int) $row['id'] ?>">Editar</a>
                                                    <form method="post" action="gestionar_registros.php" onsubmit="return confirm('¿Eliminar este registro? Esta acción no se puede deshacer.');">
                                                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                                        <input type="hidden" name="table" value="<?= h($tableKey) ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                        <button class="button button-small button-danger" type="submit">Eliminar</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>
