<?php
declare(strict_types=1);

namespace App;

use mysqli;
use Throwable;

class UsuarioService
{
    /**
     * Crea o actualiza un usuario del sistema (solo rol JEFE).
     * Hashea las contraseñas con bcrypt; al editar permite dejar la contraseña vacía para conservar la actual.
     *
     * @param array<string, mixed> $input
     * @return array{msg: string, type: string}|null
     */
    public static function guardar(mysqli $conn, array $input, string $rolActual): ?array
    {
        if (strtoupper($rolActual) !== 'JEFE') {
            return null;
        }

        try {
            $usr = trim((string) ($input['username_new'] ?? ''));
            $pwd = trim((string) ($input['password_new'] ?? ''));
            $rol = strtoupper(trim((string) ($input['rol_new'] ?? 'TEC')));
            $idu = trim((string) ($input['id_usuario_edit'] ?? ''));

            if (!in_array($rol, ['JEFE', 'TEC'], true)) {
                $rol = 'TEC';
            }

            if ($usr === '' || ($idu === '' && $pwd === '')) {
                return [
                    'msg'  => 'Error: Debe completar el nombre de usuario y la contraseña.',
                    'type' => 'danger',
                ];
            }

            if ($idu !== '') {
                $iduInt = (int) $idu;
                if ($pwd !== '') {
                    $hash = password_hash($pwd, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare('UPDATE usuarios SET username = ?, password = ?, rol = ? WHERE id_usuario = ?');
                    $stmt->bind_param('sssi', $usr, $hash, $rol, $iduInt);
                } else {
                    $stmt = $conn->prepare('UPDATE usuarios SET username = ?, rol = ? WHERE id_usuario = ?');
                    $stmt->bind_param('ssi', $usr, $rol, $iduInt);
                }
            } else {
                $hash = password_hash($pwd, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO usuarios (username, password, rol) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $usr, $hash, $rol);
            }

            $stmt->execute();
            $stmt->close();

            return [
                'msg'  => 'Usuario guardado exitosamente.',
                'type' => 'success',
            ];
        } catch (Throwable) {
            return [
                'msg'  => 'Error al guardar: Verifique que el nombre de usuario no esté repetido.',
                'type' => 'danger',
            ];
        }
    }

    /**
     * Elimina un usuario evitando que el administrador borre su propia cuenta activa.
     *
     * @return array{msg: string, type: string}|null
     */
    public static function eliminar(mysqli $conn, int $idUsuario, int $idActual, string $rolActual): ?array
    {
        if (strtoupper($rolActual) !== 'JEFE') {
            return null;
        }

        try {
            if ($idUsuario === $idActual) {
                return [
                    'msg'  => 'Operación denegada: No puedes eliminar tu propia cuenta activa.',
                    'type' => 'danger',
                ];
            }

            $stmt = $conn->prepare('DELETE FROM usuarios WHERE id_usuario = ?');
            $stmt->bind_param('i', $idUsuario);
            $stmt->execute();
            $stmt->close();

            return [
                'msg'  => 'Usuario eliminado correctamente.',
                'type' => 'warning',
            ];
        } catch (Throwable) {
            return [
                'msg'  => 'Error al eliminar el usuario.',
                'type' => 'danger',
            ];
        }
    }

    /**
     * Lista todos los usuarios registrados (sin exponer contraseñas).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listar(mysqli $conn): array
    {
        $res = $conn->query('SELECT id_usuario, username, rol FROM usuarios ORDER BY id_usuario ASC');
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }
}
