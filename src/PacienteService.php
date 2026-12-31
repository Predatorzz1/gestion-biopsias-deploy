<?php
declare(strict_types=1);

namespace App;

use mysqli;
use Throwable;

class PacienteService
{
    /**
     * Normaliza RUT chileno (sin puntos, guion y dígito verificador en mayúscula).
     */
    public static function normalizarRut(string $rut): string
    {
        return strtoupper(str_replace('.', '', trim($rut)));
    }

    /**
     * Crea o actualiza la ficha de un paciente.
     *
     * @param array<string, mixed> $input
     * @return array{msg: string, type: string}
     */
    public static function guardar(mysqli $conn, array $input): array
    {
        try {
            $idp = trim((string) ($input['id_paciente_edit'] ?? ''));

            $rut = self::normalizarRut((string) ($input['rut'] ?? ''));
            $nom = mb_convert_case(trim((string) ($input['nombre'] ?? '')), MB_CASE_TITLE, 'UTF-8');
            $ape = mb_convert_case(trim((string) ($input['apellido'] ?? '')), MB_CASE_TITLE, 'UTF-8');

            if ($nom === '' || $ape === '' || ($idp === '' && $rut === '')) {
                return [
                    'msg'  => 'Error: RUT, nombres y apellidos son obligatorios.',
                    'type' => 'danger',
                ];
            }

            $fecRaw = trim((string) ($input['fecha_nacimiento'] ?? ''));
            $fec = $fecRaw !== '' ? $fecRaw : null;
            $tel = trim((string) ($input['telefono'] ?? ''));
            $cor = trim((string) ($input['correo'] ?? ''));
            $dir = trim((string) ($input['direccion'] ?? ''));
            $pre = trim((string) ($input['prevision'] ?? 'FONASA'));

            if ($idp !== '') {
                $idInt = (int) $idp;
                $stmt = $conn->prepare(
                    'UPDATE pacientes SET nombre = ?, apellido = ?, fecha_nacimiento = ?, telefono = ?, correo = ?, direccion = ?, prevision = ? WHERE id_paciente = ?'
                );
                $stmt->bind_param('sssssssi', $nom, $ape, $fec, $tel, $cor, $dir, $pre, $idInt);
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO pacientes (rut, nombre, apellido, fecha_nacimiento, telefono, correo, direccion, prevision) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('ssssssss', $rut, $nom, $ape, $fec, $tel, $cor, $dir, $pre);
            }

            $stmt->execute();
            $stmt->close();

            return [
                'msg'  => 'Ficha del paciente guardada correctamente.',
                'type' => 'success',
            ];
        } catch (Throwable) {
            return [
                'msg'  => 'Error: No se pudo guardar. Es posible que el RUT ingresado ya pertenezca a otro paciente.',
                'type' => 'danger',
            ];
        }
    }

    /**
     * Lista pacientes con búsqueda opcional segura por ID, RUT, nombre o apellido.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listar(mysqli $conn, string $busqueda = ''): array
    {
        $busqueda = trim($busqueda);

        if ($busqueda !== '') {
            $like = '%' . $busqueda . '%';
            $stmt = $conn->prepare(
                'SELECT * FROM pacientes WHERE CAST(id_paciente AS CHAR) LIKE ? OR rut LIKE ? OR apellido LIKE ? OR nombre LIKE ? ORDER BY apellido ASC'
            );
            $stmt->bind_param('ssss', $like, $like, $like, $like);
            $stmt->execute();
            $res = $stmt->get_result();
            $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
            return $rows;
        }

        $res = $conn->query('SELECT * FROM pacientes ORDER BY apellido ASC');
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Obtiene lista liviana de pacientes para selectores de formularios.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listarParaSelect(mysqli $conn): array
    {
        $res = $conn->query('SELECT id_paciente, rut, nombre, apellido FROM pacientes ORDER BY apellido ASC, nombre ASC');
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Cuenta total de pacientes registrados.
     */
    public static function contarTotal(mysqli $conn): int
    {
        $res = $conn->query('SELECT COUNT(*) AS total FROM pacientes');
        if (!$res) {
            return 0;
        }
        $row = $res->fetch_assoc();
        return (int) ($row['total'] ?? 0);
    }
}
