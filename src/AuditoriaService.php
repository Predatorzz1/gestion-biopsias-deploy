<?php
declare(strict_types=1);

namespace App;

use mysqli;
use Throwable;

class AuditoriaService
{
    private const TABLAS_PERMITIDAS = [
        'biopsias'  => ['tabla' => 'auditoria_biopsias', 'col_id' => 'id_biopsia'],
        'pacientes' => ['tabla' => 'auditoria_pacientes', 'col_id' => 'id_paciente'],
        'usuarios'  => ['tabla' => 'auditoria_usuarios', 'col_id' => 'id_usuario'],
    ];

    /**
     * Obtiene los últimos 100 registros de auditoría con búsqueda preparada.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function obtener(mysqli $conn, string $tipo, string $busqueda = ''): array
    {
        if (!isset(self::TABLAS_PERMITIDAS[$tipo])) {
            return [];
        }

        $meta = self::TABLAS_PERMITIDAS[$tipo];
        $tabla = $meta['tabla'];
        $colId = $meta['col_id'];
        $busqueda = trim($busqueda);

        try {
            if ($busqueda !== '') {
                $like = '%' . $busqueda . '%';
                $sql = "SELECT * FROM {$tabla}
                        WHERE CAST({$colId} AS CHAR) LIKE ?
                           OR usuario LIKE ?
                           OR accion LIKE ?
                           OR CAST(id_auditoria AS CHAR) LIKE ?
                        ORDER BY fecha DESC, id_auditoria DESC
                        LIMIT 100";

                $stmt = $conn->prepare($sql);
                $stmt->bind_param('ssss', $like, $like, $like, $like);
                $stmt->execute();
                $res = $stmt->get_result();
                $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
                $stmt->close();
                return $rows;
            }

            $res = $conn->query("SELECT * FROM {$tabla} ORDER BY fecha DESC, id_auditoria DESC LIMIT 100");
            return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        } catch (Throwable) {
            return [];
        }
    }
}
