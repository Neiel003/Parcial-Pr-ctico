<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
// Solo usuarios con sesión iniciada (usa el bloque de seguridad del proyecto)
include("../comunes/bloque_Seguridad.php");

require '../vendor/autoload.php';
include("../clases/mysql.inc.php");

use Sonata\GoogleAuthenticator\GoogleAuthenticator;

$db  = new mod_db();
$pdo = $db->getConexion();

// Datos del usuario logueado (la sesión guarda el correo en $_SESSION['Usuario'])
$usuario = $db->log($_SESSION['Usuario']);
if (!$usuario) {
    header("location: ../login.php");
    exit();
}

$g = new GoogleAuthenticator();

// Función que pide la guía: guardar el secreto en la BD
function guardarSecretEnBaseDeDatos($pdo, $usuario_id, $secret) {
    $stmt = $pdo->prepare("UPDATE usuarios SET secret_2fa = :secret WHERE id = :id");
    return $stmt->execute([':secret' => $secret, ':id' => $usuario_id]);
}

// Solo se genera un secreto nuevo si el usuario aún no tiene uno,
// así recargar la página no invalida el que ya escaneó
$secret = $usuario->secret_2fa;
if (empty($secret)) {
    $secret = $g->generateSecret();
    guardarSecretEnBaseDeDatos($pdo, $usuario->id, $secret);
}

// URI estándar que entiende Google Authenticator
$correo = $usuario->Correo;
$app    = 'MiSistema';
$otpauth = 'otpauth://totp/' . rawurlencode($app . ':' . $correo)
         . '?secret=' . $secret
         . '&issuer=' . rawurlencode($app);

$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($otpauth);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Activar 2FA</title>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; }
  .caja { max-width: 420px; margin: 40px auto; background: #fff; padding: 24px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
  code { background: #eee; padding: 4px 8px; border-radius: 4px; }
</style>
</head>
<body>
<div class="caja">
  <h2>Activar autenticación de dos factores</h2>
  <p>1. Abre <strong>Google Authenticator</strong> en tu teléfono.<br>
     2. Toca <strong>+</strong> y elige <strong>Escanear código QR</strong>.</p>

  <img src="<?php echo htmlspecialchars($qr_url); ?>" alt="Escanea este QR con Google Authenticator">

  <p>¿No puedes escanear? Ingresa esta clave manualmente:<br>
     <code><?php echo htmlspecialchars($secret); ?></code></p>

  <p><a href="PanelControl.php">Volver al panel</a></p>
</div>
</body>
</html>