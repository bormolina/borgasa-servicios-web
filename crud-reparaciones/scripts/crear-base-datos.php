<?php

declare(strict_types=1);

require __DIR__ . '/../src/base-datos.php';

$ruta = rutaBaseDatos();
$directorio = dirname($ruta);

if (!is_dir($directorio)) {
    fwrite(STDERR, "No existe el directorio: {$directorio}\n");
    exit(1);
}

$pdo = conectarBaseDatos();
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS reparaciones (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        cliente TEXT NOT NULL,
        telefono TEXT NOT NULL,
        equipo TEXT NOT NULL,
        averia TEXT NOT NULL,
        estado TEXT NOT NULL DEFAULT "Recibido",
        creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        actualizado_en TEXT
    )'
);

$cantidad = (int) $pdo->query('SELECT COUNT(*) FROM reparaciones')->fetchColumn();
if ($cantidad === 0) {
    $sentencia = $pdo->prepare(
        'INSERT INTO reparaciones (cliente, telefono, equipo, averia, estado)
         VALUES (:cliente, :telefono, :equipo, :averia, :estado)'
    );
    $sentencia->execute([
        'cliente' => 'Cliente de ejemplo',
        'telefono' => '600 000 000',
        'equipo' => 'Portátil Borgasa Demo',
        'averia' => 'El equipo no inicia después de una actualización.',
        'estado' => 'En diagnóstico',
    ]);
}

echo "Base de datos preparada en {$ruta}\n";

