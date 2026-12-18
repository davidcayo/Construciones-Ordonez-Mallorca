<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

// Cargar la configuración del correo (contraseña fuera del código)
$archivo = __DIR__ . '/config-correo.php';
if (!is_file($archivo)) {
	http_response_code(500);
	exit('Falta el archivo config-correo.php en el servidor.');
}
$cfg = require $archivo;

function campo($k)
{
	return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : '';
}
function limpia($s)
{
	return str_replace(["\r", "\n", "%0a", "%0d"], ' ', $s);
}

$name     = limpia(campo('name'));
$email    = limpia(campo('email'));
$affair   = limpia(campo('affair'));
$phone    = limpia(campo('phone'));
$comments = campo('comments');

// Honeypot anti-spam
if (campo('hp_url') !== '') exit;

// Validación
$error = '';
if ($comments === '') $error = 'Por favor, escribe tu mensaje.';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Por favor, introduce un email válido.';
if ($error !== '') {
	echo '<div class="error_message">' . htmlspecialchars($error) . '</div>';
	exit;
}

$body  = "Has sido contactado por $name con el siguiente mensaje:\n\n";
$body .= "Asunto: $affair\n\n";
$body .= "Mensaje:\n$comments\n\n";
$body .= "Puedes contactar con $name por email: $email";
if ($phone !== '') $body .= " o por teléfono: $phone";

$mail = new PHPMailer(true);
try {
	$mail->isSMTP();
	$mail->Host       = $cfg['host'];
	$mail->SMTPAuth   = true;
	$mail->Username   = $cfg['user'];
	$mail->Password   = $cfg['pass'];
	$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
	$mail->Port       = $cfg['port'];
	$mail->CharSet    = 'UTF-8';

	$mail->setFrom($cfg['user'], 'Web Construcciones AV');
	$mail->addAddress($cfg['destino']);
	$mail->addReplyTo($email, $name);

	$mail->Subject = "Has sido contactado por $name";
	$mail->Body    = $body;

	$mail->send();
	header('Location: mensaje.html');
	exit;
} catch (Exception $e) {
	// Para depurar, descomenta la línea siguiente (y quítala después):
	// echo 'Error: ' . $mail->ErrorInfo;
	echo 'No se pudo enviar el mensaje. Inténtalo de nuevo más tarde.';
}
