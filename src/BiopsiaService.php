<?php
declare(strict_types=1);

namespace App;

use mysqli;
use Throwable;

class BiopsiaService
{
    /**
     * Crea o actualiza una biopsia. Calcula fecha_expiracion (30 días GES) como respaldo
     * además del trigger de MySQL.
     *
     * @param array<string, mixed> $input
     * @return array{msg: string, type: string}
     */
    public static function guardar(mysqli $conn, array $input): array
    {
        try {
            $idp = (int) ($input['id_paciente'] ?? 0);
            $org = trim((string) ($input['organo'] ?? ''));
            $fec = trim((string) ($input['fecha_ingreso'] ?? ''));
            $obs = trim((string) ($input['observaciones'] ?? ''));
            $est = trim((string) ($input['estado'] ?? 'Pendiente'));
            $idb = trim((string) ($input['id_biopsia_edit'] ?? ''));

            if (!in_array($est, ['Pendiente', 'Concluida'], true)) {
                $est = 'Pendiente';
            }

            if ($idp <= 0 || $org === '' || $fec === '') {
                return [
                    'msg'  => 'Error al procesar la biopsia. Verifique los datos.',
                    'type' => 'danger',
                ];
            }

            $fecSalida = ($est === 'Concluida') ? date('Y-m-d') : null;
            $tsIngreso = strtotime($fec);
            $fecExpiracion = $tsIngreso !== false ? date('Y-m-d', strtotime('+30 days', $tsIngreso)) : null;

            if ($idb !== '') {
                $idbInt = (int) $idb;
                $stmt = $conn->prepare(
                    'UPDATE biopsias SET id_paciente = ?, organo = ?, fecha_ingreso = ?, fecha_expiracion = ?, observaciones = ?, estado = ?, fecha_salida = ? WHERE id_biopsia = ?'
                );
                $stmt->bind_param('issssssi', $idp, $org, $fec, $fecExpiracion, $obs, $est, $fecSalida, $idbInt);
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO biopsias (id_paciente, organo, fecha_ingreso, fecha_expiracion, observaciones, estado, fecha_salida) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('issssss', $idp, $org, $fec, $fecExpiracion, $obs, $est, $fecSalida);
            }

            $stmt->execute();
            $stmt->close();

            return [
                'msg'  => 'Operación exitosa.',
                'type' => 'success',
            ];
        } catch (Throwable) {
            return [
                'msg'  => 'Error al procesar la biopsia. Verifique los datos.',
                'type' => 'danger',
            ];
        }
    }

    /**
     * Marca una biopsia como Concluida registrando la fecha de salida de hoy.
     *
     * @return array{msg: string, type: string}
     */
    public static function concluir(mysqli $conn, int $idBiopsia): array
    {
        try {
            $fecSalida = date('Y-m-d');
            $est = 'Concluida';

            $stmt = $conn->prepare('UPDATE biopsias SET estado = ?, fecha_salida = ? WHERE id_biopsia = ?');
            $stmt->bind_param('ssi', $est, $fecSalida, $idBiopsia);
            $stmt->execute();
            $stmt->close();

            return [
                'msg'  => 'Biopsia finalizada exitosamente.',
                'type' => 'success',
            ];
        } catch (Throwable) {
            return [
                'msg'  => 'Error al concluir la biopsia.',
                'type' => 'danger',
            ];
        }
    }

    /**
     * Elimina una biopsia (solo autorizado para rol JEFE).
     *
     * @return array{msg: string, type: string}
     */
    public static function eliminar(mysqli $conn, int $idBiopsia, string $rol): array
    {
        if (strtoupper($rol) !== 'JEFE') {
            return [
                'msg'  => 'Error: No tienes permisos para eliminar.',
                'type' => 'danger',
            ];
        }

        try {
            $stmt = $conn->prepare('DELETE FROM biopsias WHERE id_biopsia = ?');
            $stmt->bind_param('i', $idBiopsia);
            $stmt->execute();
            $stmt->close();

            return [
                'msg'  => 'Biopsia eliminada permanentemente.',
                'type' => 'warning',
            ];
        } catch (Throwable) {
            return [
                'msg'  => 'Error al eliminar la biopsia.',
                'type' => 'danger',
            ];
        }
    }

    /**
     * Estadísticas del semáforo GES para las tarjetas KPI del Dashboard.
     *
     * @return array{vencidas: int, peligro: int, alerta: int}
     */
    public static function obtenerEstadisticasDashboard(mysqli $conn): array
    {
        $sql = "SELECT
                    SUM(CASE WHEN DATEDIFF(fecha_expiracion, CURDATE()) < 0 THEN 1 ELSE 0 END) AS vencidas,
                    SUM(CASE WHEN DATEDIFF(fecha_expiracion, CURDATE()) BETWEEN 0 AND 5 THEN 1 ELSE 0 END) AS peligro,
                    SUM(CASE WHEN DATEDIFF(fecha_expiracion, CURDATE()) BETWEEN 6 AND 10 THEN 1 ELSE 0 END) AS alerta
                FROM biopsias
                WHERE estado != 'Concluida'";

        $res = $conn->query($sql);
        $row = $res ? $res->fetch_assoc() : [];

        return [
            'vencidas' => (int) ($row['vencidas'] ?? 0),
            'peligro'  => (int) ($row['peligro'] ?? 0),
            'alerta'   => (int) ($row['alerta'] ?? 0),
        ];
    }

    /**
     * Lista de prioridad de atención GES (biopsias pendientes ordenadas por urgencia).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listarPrioridadDashboard(mysqli $conn): array
    {
        $sql = "SELECT b.*, p.nombre, p.apellido, p.rut,
                       DATEDIFF(b.fecha_expiracion, CURDATE()) AS dias_restantes
                FROM biopsias b
                JOIN pacientes p ON b.id_paciente = p.id_paciente
                WHERE b.estado != 'Concluida'
                ORDER BY dias_restantes ASC, b.id_biopsia ASC";

        $res = $conn->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Clasifica una biopsia según sus días restantes en el semáforo GES.
     *
     * @return array{badge: string, texto: string, textClass: string}
     */
    public static function clasificarSemaforo(int $diasRestantes): array
    {
        if ($diasRestantes < 0) {
            return [
                'badge'     => 'danger',
                'texto'     => 'VENCIDA (' . abs($diasRestantes) . ' días)',
                'textClass' => 'danger',
            ];
        }

        if ($diasRestantes <= 5) {
            return [
                'badge'     => 'warning',
                'texto'     => 'PELIGRO',
                'textClass' => 'orange',
            ];
        }

        if ($diasRestantes <= 10) {
            return [
                'badge'     => 'warning',
                'texto'     => 'ALERTA',
                'textClass' => 'dark',
            ];
        }

        return [
            'badge'     => 'success',
            'texto'     => 'OK',
            'textClass' => 'dark',
        ];
    }

    /**
     * Lista biopsias filtradas por estado ('pendientes' o 'concluidas') y búsqueda segura.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listarPorEstado(mysqli $conn, bool $concluidas, string $busqueda = ''): array
    {
        $condEstado = $concluidas ? "b.estado = 'Concluida'" : "b.estado != 'Concluida'";
        $orderBy = $concluidas ? 'b.fecha_salida DESC, b.id_biopsia DESC' : 'b.id_biopsia DESC';
        $busqueda = trim($busqueda);

        if ($busqueda !== '') {
            $like = '%' . $busqueda . '%';
            $sql = "SELECT b.*, p.rut, p.nombre, p.apellido
                    FROM biopsias b
                    JOIN pacientes p ON b.id_paciente = p.id_paciente
                    WHERE {$condEstado}
                      AND (CAST(b.id_biopsia AS CHAR) LIKE ?
                           OR CAST(p.id_paciente AS CHAR) LIKE ?
                           OR p.rut LIKE ?
                           OR p.apellido LIKE ?
                           OR p.nombre LIKE ?
                           OR b.organo LIKE ?)
                    ORDER BY {$orderBy}";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ssssss', $like, $like, $like, $like, $like, $like);
            $stmt->execute();
            $res = $stmt->get_result();
            $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
            return $rows;
        }

        $sql = "SELECT b.*, p.rut, p.nombre, p.apellido
                FROM biopsias b
                JOIN pacientes p ON b.id_paciente = p.id_paciente
                WHERE {$condEstado}
                ORDER BY {$orderBy}";

        $res = $conn->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Busca una biopsia por ID junto con el paciente asociado.
     *
     * @return array<string, mixed>|null
     */
    public static function buscarPorId(mysqli $conn, int $idBiopsia): ?array
    {
        $stmt = $conn->prepare(
            'SELECT b.id_biopsia, b.organo, b.estado, b.fecha_ingreso, b.fecha_expiracion, p.nombre, p.apellido, p.rut
             FROM biopsias b
             JOIN pacientes p ON b.id_paciente = p.id_paciente
             WHERE b.id_biopsia = ?
             LIMIT 1'
        );
        $stmt->bind_param('i', $idBiopsia);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        return $row ?: null;
    }
}
