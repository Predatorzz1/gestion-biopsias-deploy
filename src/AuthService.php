<?php
declare(strict_types=1);

namespace App;

use mysqli;
use Throwable;

class AuthService
{
    /**
     * Valida credenciales contra la tabla `usuarios`.
     * Soporta contraseñas hasheadas con bcrypt/argon2 y migración transparente
     * si existe un usuario heredado con contraseña en texto plano.
     *
     * @return array{id_usuario: int, username: string, rol: string}|false
     */
    public static function verificarLogin(mysqli $conn, string $username, string $password): array|false
    {
        $username = trim($username);
        $password = trim($password);

        if ($username === '' || $password === '') {
            return false;
        }

        try {
            $stmt = $conn->prepare('SELECT id_usuario, username, password, rol FROM usuarios WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $res = $stmt->get_result();

            if (!$res || $res->num_rows === 0) {
                $stmt->close();
                return false;
            }

            $usuario = $res->fetch_assoc();
            $stmt->close();

            if (!$usuario) {
                return false;
            }

            $storedPassword = (string) ($usuario['password'] ?? '');
            $isValid = false;
            $needsRehash = false;

            if (password_get_info($storedPassword)['algo'] !== null) {
                $isValid = password_verify($password, $storedPassword);
                if ($isValid && password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
                    $needsRehash = true;
                }
            } elseif (hash_equals($storedPassword, $password)) {
                // Compatibilidad con registros antiguos sin hash: se migran automáticamente a bcrypt
                $isValid = true;
                $needsRehash = true;
            }

            if (!$isValid) {
                return false;
            }

            if ($needsRehash) {
                try {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = $conn->prepare('UPDATE usuarios SET password = ? WHERE id_usuario = ?');
                    $uid = (int) $usuario['id_usuario'];
                    $upd->bind_param('si', $newHash, $uid);
                    $upd->execute();
                    $upd->close();
                } catch (Throwable) {
                    // Si la migración automática falla (p. ej. BD solo lectura o mock), no bloquea el login
                }
            }

            return [
                'id_usuario' => (int) $usuario['id_usuario'],
                'username'   => (string) $usuario['username'],
                'rol'        => strtoupper((string) $usuario['rol']),
            ];
        } catch (Throwable) {
            return false;
        }
    }
}
