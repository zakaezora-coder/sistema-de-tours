<?php
require_once __DIR__ . '/../configuracion/seguridad_sesion.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: inicio_sesion.php');
    exit;
}

$tables = require __DIR__ . '/../configuracion/estructura_tablas.php';
$tableKey = $_POST['table'] ?? $_GET['table'] ?? '';
if (!is_string($tableKey) || !isset($tables[$tableKey])) {
    header('Location: panel_administracion.php');
    exit;
}

$config = $tables[$tableKey];
$pdo = get_pdo();
$options = [];

foreach ($config['fields'] as $name => $field) {
    if ($field['type'] === 'reference') {
        $source = $field['source'];
        $statement = $source === 'turistas'
            ? $pdo->query('SELECT id, nombre, apellido FROM turistas ORDER BY nombre, apellido')
            : $pdo->query('SELECT id, nombre, apellido FROM gia ORDER BY nombre, apellido');
        $options[$name] = [];
        foreach ($statement->fetchAll() as $row) {
            $options[$name][(string) $row['id']] = trim($row['nombre'] . ' ' . $row['apellido']);
        }
    } elseif ($field['type'] === 'select') {
        $options[$name] = $field['options'];
    }
}

$action = 'create';
$recordId = null;
$formValues = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedAction = $_POST['action'] ?? '';
    $action = is_string($postedAction) ? $postedAction : '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
    } elseif ($action === 'delete') {
        $postedId = $_POST['id'] ?? '';
        $recordId = is_string($postedId) ? filter_var($postedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        if ($recordId === false) {
            $errors[] = 'El registro seleccionado no es válido.';
        } else {
            try {
                $statement = $pdo->prepare("DELETE FROM `{$config['table']}` WHERE id = :id");
                $statement->execute(['id' => $recordId]);
                $_SESSION['flash_message'] = $statement->rowCount() > 0
                    ? 'El registro fue eliminado.'
                    : 'No se encontró el registro para eliminar.';
                header('Location: panel_administracion.php');
                exit;
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $errors[] = 'No se puede eliminar este registro porque está relacionado con una visita. Elimina primero esa visita.';
            }
        }
    } elseif ($action === 'create' || $action === 'edit') {
        $postedId = $_POST['id'] ?? '';
        if ($action === 'edit') {
            $recordId = is_string($postedId) ? filter_var($postedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
            if ($recordId === false) {
                $errors[] = 'El registro seleccionado no es válido.';
            }
        }

        $values = [];
        foreach ($config['fields'] as $name => $field) {
            $rawValue = $_POST[$name] ?? '';
            $value = is_string($rawValue) ? trim($rawValue) : '';
            $formValues[$name] = $value;

            if ($field['required'] && $value === '') {
                $errors[] = 'Completa el campo «' . $field['label'] . '».';
                continue;
            }

            if ($value !== '' && $field['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'El correo electrónico no tiene un formato válido.';
                continue;
            }

            if ($value !== '' && $field['type'] === 'number' && (!is_numeric($value) || (float) $value < 0)) {
                $errors[] = 'El precio debe ser un número igual o mayor que cero.';
                continue;
            }

            if ($value !== '' && isset($options[$name]) && !array_key_exists($value, $options[$name])) {
                $errors[] = 'Selecciona una opción válida para «' . $field['label'] . '».';
                continue;
            }

            if ($value === '' && !$field['required']) {
                $values[$name] = null;
            } else {
                $values[$name] = $value;
            }
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $columns = array_keys($values);
                    $columnSql = implode(', ', array_map(function ($column) {
                        return '`' . $column . '`';
                    }, $columns));
                    $placeholderSql = implode(', ', array_map(function ($column) {
                        return ':' . $column;
                    }, $columns));
                    $statement = $pdo->prepare(
                        "INSERT INTO `{$config['table']}` ({$columnSql}) VALUES ({$placeholderSql})"
                    );
                    $statement->execute($values);
                    $_SESSION['flash_message'] = 'El registro fue agregado.';
                } else {
                    $setSql = implode(', ', array_map(function ($column) {
                        return '`' . $column . '` = :value_' . $column;
                    }, array_keys($values)));
                    $parameters = [];
                    foreach ($values as $column => $value) {
                        $parameters['value_' . $column] = $value;
                    }
                    $parameters['id'] = $recordId;
                    $statement = $pdo->prepare(
                        "UPDATE `{$config['table']}` SET {$setSql} WHERE id = :id"
                    );
                    $statement->execute($parameters);
                    $_SESSION['flash_message'] = 'El registro fue actualizado.';
                }

                header('Location: panel_administracion.php');
                exit;
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $errors[] = 'No se pudo guardar: revisa que el correo no esté repetido y que las relaciones sean válidas.';
            }
        }
    } else {
        $errors[] = 'La acción solicitada no es válida.';
    }
} elseif (isset($_GET['id'])) {
    $action = 'edit';
    $recordId = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($recordId === false) {
        http_response_code(400);
        exit('El registro seleccionado no es válido.');
    }

    $statement = $pdo->prepare("SELECT * FROM `{$config['table']}` WHERE id = :id");
    $statement->execute(['id' => $recordId]);
    $record = $statement->fetch();
    if ($record === false) {
        http_response_code(404);
        exit('No se encontró el registro.');
    }

    foreach ($config['fields'] as $name => $field) {
        $formValues[$name] = (string) ($record[$name] ?? '');
    }
} else {
    foreach ($config['fields'] as $name => $field) {
        $formValues[$name] = $field['type'] === 'select' && isset($field['options'])
            ? (string) array_key_first($field['options'])
            : '';
    }
}

$isEditing = $action === 'edit';
$title = ($isEditing ? 'Editar ' : 'Agregar ') . $config['title'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> | Tours</title>
    <link rel="stylesheet" href="../recursos/estilos.css">
</head>
<body class="manage-page">
    <header class="dashboard-header">
        <a class="brand brand-dark" href="panel_administracion.php">
            <span class="brand-mark" aria-hidden="true">T</span>
            <span>Tours</span>
        </a>
        <a class="button button-small button-secondary button-link" href="panel_administracion.php">Volver a las tablas</a>
    </header>

    <main class="manage-main">
        <section class="manage-card">
            <p class="eyebrow">Administración de <?= h(strtolower($config['title'])) ?></p>
            <h1><?= h($title) ?></h1>
            <p class="intro"><?= $isEditing ? 'Modifica los datos y guarda los cambios.' : 'Completa los datos para agregar un nuevo registro.' ?></p>

            <?php foreach ($errors as $error): ?>
                <p class="notice notice-error" role="alert"><?= h($error) ?></p>
            <?php endforeach; ?>

            <?php if ($tableKey === 'visitas' && (count($options['turista_id']) === 0 || count($options['guia_id']) === 0)): ?>
                <p class="notice" role="status">Para registrar una visita, primero agrega al menos un turista y un guía.</p>
            <?php endif; ?>

            <form method="post" action="gestionar_registros.php?table=<?= h($tableKey) ?><?= $isEditing ? '&id=' . (int) $recordId : '' ?>">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="table" value="<?= h($tableKey) ?>">
                <input type="hidden" name="action" value="<?= $isEditing ? 'edit' : 'create' ?>">
                <?php if ($isEditing): ?>
                    <input type="hidden" name="id" value="<?= (int) $recordId ?>">
                <?php endif; ?>

                <?php foreach ($config['fields'] as $name => $field): ?>
                    <label for="<?= h($name) ?>"><?= h($field['label']) ?></label>
                    <?php if ($field['type'] === 'textarea'): ?>
                        <textarea id="<?= h($name) ?>" name="<?= h($name) ?>" rows="4" <?= $field['required'] ? 'required' : '' ?>><?= h($formValues[$name] ?? '') ?></textarea>
                    <?php elseif ($field['type'] === 'select' || $field['type'] === 'reference'): ?>
                        <select id="<?= h($name) ?>" name="<?= h($name) ?>" <?= $field['required'] ? 'required' : '' ?>>
                            <option value="">Selecciona una opción</option>
                            <?php foreach ($options[$name] as $value => $label): ?>
                                <option value="<?= h((string) $value) ?>" <?= (string) ($formValues[$name] ?? '') === (string) $value ? 'selected' : '' ?>>
                                    <?= h($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input id="<?= h($name) ?>" name="<?= h($name) ?>" type="<?= h($field['type']) ?>" value="<?= h($formValues[$name] ?? '') ?>" <?= isset($field['maxlength']) ? 'maxlength="' . (int) $field['maxlength'] . '"' : '' ?> <?= isset($field['step']) ? 'step="' . h($field['step']) . '"' : '' ?> <?= $field['required'] ? 'required' : '' ?>>
                    <?php endif; ?>
                <?php endforeach; ?>

                <div class="form-actions">
                    <button class="button button-primary" type="submit"><?= $isEditing ? 'Guardar cambios' : 'Agregar registro' ?></button>
                    <a class="button button-secondary button-link" href="panel_administracion.php">Cancelar</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
