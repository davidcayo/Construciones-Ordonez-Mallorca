<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

// ---------------- CONFIGURACIÓN ----------------
$smtp_host = "smtp.hostinger.com";
$smtp_port = 465;
$smtp_user = "contacto@construccionesav.com";
$smtp_pass = "Contactoconstruccionesav#123";

// Dónde recibes los mensajes (tu Gmail de prueba; luego el oficial)
$address = "pedroparkerd@gmail.com";
// -----------------------------------------------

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
$website  = limpia(campo('website'));
$comments = campo('comments');

// Honeypot anti-spam (campo oculto name="hp_url" en el formulario)
if (campo('hp_url') !== '') exit;

// Validación
$error = '';
if ($comments === '') {
	$error = 'Por favor, escribe tu mensaje.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
	$error = 'Por favor, introduce un email válido.';
}
if ($error !== '') {
	echo '<div class="error_message">' . htmlspecialchars($error) . '</div>';
	exit;
}

// Cuerpo del mensaje
$body  = "Has sido contactado por $name con el siguiente mensaje:\n\n";
$body .= "Asunto: $affair\n\n";
$body .= "Mensaje:\n$comments\n\n";
$body .= "Puedes contactar con $name por email: $email";
if ($phone !== '')   $body .= " o por teléfono: $phone";
if ($website !== '') $body .= ". Su web es: $website";

$mail = new PHPMailer(true);

try {
	$mail->isSMTP();
	$mail->Host       = $smtp_host;
	$mail->SMTPAuth   = true;
	$mail->Username   = $smtp_user;
	$mail->Password   = $smtp_pass;
	$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
	$mail->Port       = $smtp_port;
	$mail->CharSet    = 'UTF-8';

	// El From SIEMPRE es tu buzón; el visitante va en Reply-To
	$mail->setFrom($smtp_user, 'Web Construcciones AV');
	$mail->addAddress($address);
	$mail->addReplyTo($email, $name);

	$mail->Subject = "Has sido contactado por $name";
	$mail->Body    = $body;

	$mail->send();
	header("Location: mensaje.html");
	exit;
} catch (Exception $e) {
	// Para depurar, descomenta la línea siguiente (y quítala después):
	// echo 'Error: ' . $mail->ErrorInfo;
	echo 'No se pudo enviar el mensaje. Inténtalo de nuevo más tarde.';
}
