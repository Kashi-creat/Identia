<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarEmailInvitacion($destinatario, $nombreCompleto, $username, $token, $activationUrl) {
    $mail = new PHPMailer(true);

    try {
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = getenv('SMTP_USER');  // configurar en el servidor (variable de entorno)
        $mail->Password   = getenv('SMTP_PASS');  // App Password de Gmail, nunca en el código
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // Remitente y destinatario
        $mail->setFrom(getenv('SMTP_USER'), 'Identia HR');
        $mail->addAddress($destinatario, $nombreCompleto);

        // Contenido del email
        $mail->isHTML(true);
        $mail->Subject = '🔐 Bienvenido a Identia HR - Activa tu cuenta';
        $mail->Body    = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .code-box { background: white; border: 2px dashed #667eea; padding: 20px; text-align: center; margin: 20px 0; border-radius: 8px; }
                .code { font-size: 24px; font-weight: bold; color: #667eea; letter-spacing: 2px; }
                .button { display: inline-block; background: #667eea; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; margin: 20px 0; font-weight: bold; }
                .info { background: #e3f2fd; padding: 15px; border-left: 4px solid #2196f3; margin: 20px 0; }
                .footer { text-align: center; color: #999; font-size: 12px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔐 Bienvenido a Identia HR</h1>
                </div>
                <div class='content'>
                    <h2>Hola {$nombreCompleto},</h2>
                    
                    <p>Tu cuenta de empleado ha sido creada exitosamente. Para activarla y configurar tu acceso biométrico (huella digital), necesitas completar el proceso de activación.</p>
                    
                    <div class='info'>
                        <strong>📱 Importante:</strong> Debes realizar este proceso desde tu dispositivo móvil con sensor de huella digital o reconocimiento facial.
                    </div>
                    
                    <h3>Tus credenciales de acceso:</h3>
                    <p><strong>Usuario:</strong> {$username}</p>
                    
                    <div class='code-box'>
                        <p style='margin: 0; font-size: 14px; color: #666;'>Código de Activación:</p>
                        <div class='code'>{$token}</div>
                    </div>
                    
                    <div style='text-align: center;'>
                        <a href='{$activationUrl}' class='button'>🚀 Activar Mi Cuenta</a>
                    </div>
                    
                    <h3>Pasos para activar tu cuenta:</h3>
                    <ol>
                        <li>Abre el enlace anterior desde tu <strong>dispositivo móvil</strong></li>
                        <li>Ingresa tu usuario: <strong>{$username}</strong></li>
                        <li>Ingresa el código de activación mostrado arriba</li>
                        <li>Registra tu huella digital o reconocimiento facial</li>
                        <li>¡Listo! Podrás iniciar sesión con tu huella</li>
                    </ol>
                    
                    <div class='info'>
                        <strong>🔒 Seguridad:</strong> Tu huella digital nunca sale de tu dispositivo. Solo se almacena una firma criptográfica para validar tu identidad.
                    </div>
                    
                    <p>Si tienes alguna duda, contacta al administrador de sistemas.</p>
                    
                    <div class='footer'>
                        <p>Este es un mensaje automático, por favor no responder.</p>
                        <p>© 2025 Identia HR - Sistema de Recursos Humanos</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";

        $mail->AltBody = "Hola {$nombreCompleto},\n\nTu cuenta ha sido creada.\n\nUsuario: {$username}\nCódigo: {$token}\n\nActiva tu cuenta en: {$activationUrl}";

        $mail->send();
        return ['success' => true];
        
    } catch (Exception $e) {
        error_log("Error enviando email: {$mail->ErrorInfo}");
        return ['success' => false, 'error' => $mail->ErrorInfo];
    }
}
?>
