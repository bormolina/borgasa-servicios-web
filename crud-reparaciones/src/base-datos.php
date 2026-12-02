<?php

declare(strict_types=1);

function rutaBaseDatos(): string
{
    $rutaConfigurada = getenv('BORGASA_DB_PATH');

    return $rutaConfigurada !== false && $rutaConfigurada !== ''
        ? $rutaConfigurada
        : '/var/lib/borgasa/reparaciones.sqlite';
}

function conectarBaseDatos(): PDO
{
    $pdo = new PDO('sqlite:' . rutaBaseDatos());
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    return $pdo;
}

