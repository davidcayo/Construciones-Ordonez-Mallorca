<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

// ---------------- CONFIGURACIÓN ----------------
// Dónde recibes los mensajes (puede ser tu Gmail o un buzón del dominio)
$address = "pedroparkerd@gmail.com";

// Remitente: DEBE ser un buzón creado en Hostinger con tu dominio
$from = "contacto@construccionesav.com";
// -----------------------------------------------

// Leer campos de forma explícita (sin extract)
function campo($k)
{
	$v = isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : '';
	return $v;
}
// Quitar saltos de línea para evitar inyección de cabeceras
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

// Honeypot anti-spam: añade en el HTML un campo oculto name="hp_url"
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

// Construir el correo
$subject = "Has sido contactado por $name";
$subject = mb_encode_mimeheader($subject, 'UTF-8');

$body  = "Has sido contactado por $name con el siguiente mensaje:" . PHP_EOL . PHP_EOL;
$body .= "Asunto: $affair" . PHP_EOL . PHP_EOL;
$body .= "Mensaje:" . PHP_EOL . $comments . PHP_EOL . PHP_EOL;
$body .= "Puedes contactar con $name por email: $email";
if ($phone !== '')   $body .= " o por teléfono: $phone";
if ($website !== '') $body .= ". Su web es: $website";
$body = wordwrap($body, 70);

$headers  = "From: Web Construcciones AV <$from>" . PHP_EOL;
$headers .= "Reply-To: $email" . PHP_EOL;
$headers .= "MIME-Version: 1.0" . PHP_EOL;
$headers .= "Content-Type: text/plain; charset=utf-8" . PHP_EOL;
$headers .= "Content-Transfer-Encoding: 8bit" . PHP_EOL;

if (mail($address, $subject, $body, $headers, "-f" . $from)) {
	header("Location: mensaje.html");
	exit;
} else {
	echo 'No se pudo enviar el mensaje. Inténtalo de nuevo más tarde.';
}
