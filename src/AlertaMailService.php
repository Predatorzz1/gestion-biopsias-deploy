<?php
declare(strict_types=1);

namespace App;

use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

class AlertaMailService
{
    /**
     * Envía una alerta manual por correo SMTP usando variables de entorno.
     * Si el SMTP no está configurado, responde con un mensaje informativo sin romper la app.
     *
     * @param array<string, mixed> $biopsia
     * @return array{ok: bool, msg: string, type: string}
     */
    public static function enviarAlertaBiopsia(array $biopsia): array
    {
        $smtpUser = (string) env('SMTP_USER', '');
        $smtpPass = (string) env('SMTP_PASS', '');
        $alertTo  = (string) env('ALERT_TO_EMAIL', '');

        if ($smtpUser === '' || $smtpPass === '' || $alertTo === '') {
            return [
                'ok'   => false,
                'msg'  => 'Alerta registrada para BIO-' . (int) $biopsia['id_biopsia'] . ' (el envío de correo SMTP no está configurado en el servidor).',
                'type' => 'info',
            ];
        }

        if (!class_exists(PHPMailer::class)) {
            return [
                'ok'   => false,
                'msg'  => 'No se encontró PHPMailer instalado. Ejecute composer install.',
                'type' => 'danger',
            ];
        }

        try {
            $mail = new PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host       = (string) env('SMTP_HOST', 'smtp.gmail.com');
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = (string) env('SMTP_SECURE', 'tls');
            $mail->Port       = (int) env('SMTP_PORT', 587);
            $mail->Timeout    = 10;

            $fromEmail = (string) env('SMTP_FROM_EMAIL', $smtpUser);
            $fromName  = (string) env('SMTP_FROM_NAME', 'Sistema de Biopsias - Hospital Talca');

            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($alertTo);

            $idBio    = (int) $biopsia['id_biopsia'];
            $organo   = e($biopsia['organo'] ?? '');
            $estado   = e($biopsia['estado'] ?? '');
            $paciente = e(trim(($biopsia['nombre'] ?? '') . ' ' . ($biopsia['apellido'] ?? '')));
            $rut      = e($biopsia['rut'] ?? '');
            $vence    = e(formatDateDMY($biopsia['fecha_expiracion'] ?? null));

            $mail->isHTML(true);
            $mail->Subject = "ALERTA GES: Biopsia BIO-{$idBio} requiere atención urgente";
            $mail->Body = "
                <h3>Alerta Manual de Prioridad - Hospital Talca</h3>
                <p>Se ha generado una solicitud de revisión urgente para la siguiente muestra:</p>
                <ul>
                    <li><strong>ID Biopsia:</strong> BIO-{$idBio}</li>
                    <li><strong>Paciente:</strong> {$paciente} ({$rut})</li>
                    <li><strong>Órgano:</strong> {$organo}</li>
                    <li><strong>Fecha Expiración GES:</strong> {$vence}</li>
                    <li><strong>Estado Actual:</strong> {$estado}</li>
                </ul>
            ";

            $mail->send();

            return [
                'ok'   => true,
                'msg'  => "Alerta enviada correctamente para la biopsia BIO-{$idBio}.",
                'type' => 'success',
            ];
        } catch (Throwable) {
            return [
                'ok'   => false,
                'msg'  => 'No se pudo enviar el correo de alerta. Verifique la configuración SMTP.',
                'type' => 'danger',
            ];
        }
    }
}
