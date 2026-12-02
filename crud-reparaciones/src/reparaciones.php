<?php

declare(strict_types=1);

final class Reparaciones
{
    public const ESTADOS = ['Recibido', 'En diagnóstico', 'Esperando pieza', 'En reparación', 'Terminado'];

    public function __construct(private PDO $pdo)
    {
    }

    public function todas(): array
    {
        return $this->pdo
            ->query('SELECT * FROM reparaciones ORDER BY datetime(creado_en) DESC, id DESC')
            ->fetchAll();
    }

    public function crear(array $datos): void
    {
        $sentencia = $this->pdo->prepare(
            'INSERT INTO reparaciones (cliente, telefono, equipo, averia, estado)
             VALUES (:cliente, :telefono, :equipo, :averia, :estado)'
        );
        $sentencia->execute($datos);
    }

    public function actualizar(int $id, array $datos): void
    {
        $datos['id'] = $id;
        $sentencia = $this->pdo->prepare(
            'UPDATE reparaciones
             SET cliente = :cliente, telefono = :telefono, equipo = :equipo,
                 averia = :averia, estado = :estado, actualizado_en = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $sentencia->execute($datos);
    }

    public function eliminar(int $id): void
    {
        $sentencia = $this->pdo->prepare('DELETE FROM reparaciones WHERE id = :id');
        $sentencia->execute(['id' => $id]);
    }
}

