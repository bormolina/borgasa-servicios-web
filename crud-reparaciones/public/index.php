<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/../src/base-datos.php';
require __DIR__ . '/../src/reparaciones.php';

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function datosFormulario(array $origen): array
{
    $estado = trim((string) ($origen['estado'] ?? 'Recibido'));
    if (!in_array($estado, Reparaciones::ESTADOS, true)) {
        $estado = 'Recibido';
    }

    return [
        'cliente' => trim((string) ($origen['cliente'] ?? '')),
        'telefono' => trim((string) ($origen['telefono'] ?? '')),
        'equipo' => trim((string) ($origen['equipo'] ?? '')),
        'averia' => trim((string) ($origen['averia'] ?? '')),
        'estado' => $estado,
    ];
}

function validar(array $datos): array
{
    $errores = [];
    foreach (['cliente', 'telefono', 'equipo', 'averia'] as $campo) {
        if ($datos[$campo] === '') {
            $errores[] = "El campo {$campo} es obligatorio.";
        }
    }
    return $errores;
}

function redirigir(string $mensaje): never
{
    header('Location: ./?mensaje=' . rawurlencode($mensaje));
    exit;
}

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

try {
    $reparaciones = new Reparaciones(conectarBaseDatos());
} catch (Throwable $error) {
    http_response_code(500);
    exit('No se puede abrir la base de datos. Ejecuta el script de inicialización y revisa sus permisos.');
}

$errores = [];
$datos = datosFormulario([]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('La solicitud no es válida.');
    }

    $accion = (string) ($_POST['accion'] ?? '');
    try {
        if ($accion === 'eliminar') {
            $reparaciones->eliminar((int) ($_POST['id'] ?? 0));
            redirigir('Entrada eliminada correctamente.');
        }

        $datos = datosFormulario($_POST);
        $errores = validar($datos);
        if ($errores === []) {
            if ($accion === 'crear') {
                $reparaciones->crear($datos);
                redirigir('Reparación registrada correctamente.');
            }
            if ($accion === 'actualizar') {
                $reparaciones->actualizar((int) ($_POST['id'] ?? 0), $datos);
                redirigir('Reparación actualizada correctamente.');
            }
        }
    } catch (Throwable $error) {
        $errores[] = 'No se ha podido completar la operación.';
    }
}

$listado = $reparaciones->todas();
$mensaje = trim((string) ($_GET['mensaje'] ?? ''));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Gestión de reparaciones | Borgasa</title>
  <link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
  <header>
    <a class="marca" href="./"><span>B</span><strong>Borgasa</strong><small>laboratorio :8080</small></a>
    <span class="entorno">Entorno de pruebas</span>
  </header>

  <main>
    <section class="cabecera-pagina">
      <div><p class="supertitulo">GESTIÓN DEL TALLER</p><h1>Reparaciones</h1><p>Registra entradas y actualiza el estado de cada intervención.</p></div>
      <a class="boton" href="#nueva">Nueva reparación</a>
    </section>

    <?php if ($mensaje !== ''): ?><p class="mensaje exito" role="status"><?= escapar($mensaje) ?></p><?php endif; ?>
    <?php if ($errores !== []): ?>
      <div class="mensaje error" role="alert"><strong>Revisa los datos:</strong><ul><?php foreach ($errores as $error): ?><li><?= escapar($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <section class="panel" id="nueva">
      <div class="panel-titulo"><div><p class="supertitulo">CREATE</p><h2>Registrar una entrada</h2></div><span>Todos los campos son obligatorios</span></div>
      <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
        <input type="hidden" name="accion" value="crear">
        <label>Cliente<input name="cliente" value="<?= escapar($datos['cliente']) ?>" required></label>
        <label>Teléfono<input name="telefono" value="<?= escapar($datos['telefono']) ?>" required></label>
        <label>Equipo<input name="equipo" value="<?= escapar($datos['equipo']) ?>" required></label>
        <label>Estado<select name="estado"><?php foreach (Reparaciones::ESTADOS as $estado): ?><option<?= $estado === $datos['estado'] ? ' selected' : '' ?>><?= escapar($estado) ?></option><?php endforeach; ?></select></label>
        <label class="ancho">Avería indicada<textarea name="averia" rows="3" required><?= escapar($datos['averia']) ?></textarea></label>
        <div class="ancho acciones"><button class="boton" type="submit">Registrar reparación</button></div>
      </form>
    </section>

    <section class="panel listado">
      <div class="panel-titulo"><div><p class="supertitulo">READ · UPDATE · DELETE</p><h2>Entradas registradas</h2></div><span><?= count($listado) ?> registros</span></div>
      <?php if ($listado === []): ?><p class="vacio">Todavía no hay reparaciones registradas.</p><?php endif; ?>
      <?php foreach ($listado as $fila): ?>
        <article class="reparacion">
          <div class="resumen">
            <span class="identificador">#<?= (int) $fila['id'] ?></span>
            <div><h3><?= escapar($fila['equipo']) ?></h3><p><?= escapar($fila['cliente']) ?> · <?= escapar($fila['telefono']) ?></p></div>
            <span class="estado estado-<?= escapar(strtolower(str_replace([' ', 'ó'], ['-', 'o'], $fila['estado']))) ?>"><?= escapar($fila['estado']) ?></span>
          </div>
          <p class="averia"><?= escapar($fila['averia']) ?></p>
          <details>
            <summary>Editar entrada</summary>
            <form method="post" class="formulario editar">
              <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
              <input type="hidden" name="accion" value="actualizar"><input type="hidden" name="id" value="<?= (int) $fila['id'] ?>">
              <label>Cliente<input name="cliente" value="<?= escapar($fila['cliente']) ?>" required></label>
              <label>Teléfono<input name="telefono" value="<?= escapar($fila['telefono']) ?>" required></label>
              <label>Equipo<input name="equipo" value="<?= escapar($fila['equipo']) ?>" required></label>
              <label>Estado<select name="estado"><?php foreach (Reparaciones::ESTADOS as $estado): ?><option<?= $estado === $fila['estado'] ? ' selected' : '' ?>><?= escapar($estado) ?></option><?php endforeach; ?></select></label>
              <label class="ancho">Avería indicada<textarea name="averia" rows="3" required><?= escapar($fila['averia']) ?></textarea></label>
              <div class="ancho acciones"><button class="boton" type="submit">Guardar cambios</button></div>
            </form>
          </details>
          <form method="post" class="eliminar" onsubmit="return confirm('¿Eliminar esta entrada?');">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $fila['id'] ?>">
            <button type="submit">Eliminar</button>
          </form>
        </article>
      <?php endforeach; ?>
    </section>
  </main>
  <footer><span>Borgasa · aplicación educativa</span><span>PHP + PDO + SQLite</span></footer>
</body>
</html>

