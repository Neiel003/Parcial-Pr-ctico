<?php
session_start();
require 'vendor/autoload.php';
include("clases/mysql.inc.php");
include("clases/SanitizarEntrada.php");
include("clases/TokenCSRF.php");

use Sonata\GoogleAuthenticator\GoogleAuthenticator;

// Solo llega aquí quien acaba de registrarse o hizo login sin tener 2FA
if (empty($_SESSION['pendiente_qr'])) {
    header("location: login.php");
    exit();
}

$db  = new mod_db();
$pdo = $db->getConexion();
$usuario = $db->log($_SESSION['pendiente_qr']);

if (!$usuario) {
    unset($_SESSION['pendiente_qr'], $_SESSION['secret_temp']);
    header("location: login.php");
    exit();
}

// Si ya tiene 2FA configurado, no se reconfigura: debe verificar su código
if (!empty($usuario->secret_2fa)) {
    unset($_SESSION['pendiente_qr'], $_SESSION['secret_temp']);
    $_SESSION['pendiente_2fa'] = $usuario->Usuario;
    header("location: verificar2fa.php");
    exit();
}

$g = new GoogleAuthenticator();

// El secreto queda temporal en la sesión; solo se guarda en la BD
// cuando el usuario confirma que escaneó el QR con un código válido
if (empty($_SESSION['secret_temp'])) {
    $_SESSION['secret_temp'] = $g->generateSecret();
}
$secret = SanitizarEntrada::limpiarSecreto($_SESSION['secret_temp']);

$mensaje = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    TokenCSRF::exigir();
    $codigo = preg_replace('/\D/', '', $_POST['codigo_2fa'] ?? '');

    if (strlen($codigo) === 6 && $g->checkCode($secret, $codigo)) {
        // Confirmado: se guarda el secreto y se concede el acceso
        $stmt = $pdo->prepare("UPDATE usuarios SET secret_2fa = :s WHERE id = :id");
        $stmt->execute([':s' => $secret, ':id' => $usuario->id]);

        $_SESSION['autenticado'] = "SI";
        $_SESSION['verificacion_2fa'] = "SI";
        $_SESSION['Usuario'] = $usuario->Usuario;
        unset($_SESSION['pendiente_qr'], $_SESSION['secret_temp']);
        header("location: formularios/PanelControl.php");
        exit();
    } else {
        $mensaje = "Código incorrecto. Revisa que escaneaste el QR y escribe el código actual.";
    }
}

// URI estándar que entiende Google Authenticator
$app = 'MiSistema';
$otpauth = 'otpauth://totp/' . rawurlencode($app . ':' . $usuario->Correo)
         . '?secret=' . $secret
         . '&issuer=' . rawurlencode($app);
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($otpauth);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Configurar autenticación en dos pasos</title>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; }
  .caja { max-width: 420px; margin: 40px auto; background: #fff; padding: 24px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
  code { background: #eee; padding: 4px 8px; border-radius: 4px; }
  input[type=text] { width: 100%; padding: 10px; font-size: 22px; text-align: center; letter-spacing: 6px; box-sizing: border-box; }
  button { margin-top: 14px; width: 100%; padding: 10px; cursor: pointer; }
  .error { color: red; }
</style>
</head>
<body>
<div class="caja">
  <h2>Configura tu autenticación en dos pasos</h2>
  <p>1. Abre <strong>Google Authenticator</strong> y toca <strong>+</strong>.<br>
     2. Elige <strong>Escanear código QR</strong> y escanea este código.</p>

  <img src="<?php echo htmlspecialchars($qr_url); ?>" alt="Escanea este QR con Google Authenticator">

  <p>¿No puedes escanear? Ingresa esta clave manualmente:<br>
     <code><?php echo htmlspecialchars($secret); ?></code></p>

  <p>3. Escribe el código de 6 dígitos que muestra la app para terminar:</p>

  <?php if ($mensaje !== ""): ?>
    <p class="error"><?php echo htmlspecialchars($mensaje); ?></p>
  <?php endif; ?>

  <form method="post" action="configurar2fa.php">
    <?php echo TokenCSRF::campo(); ?>
    <input type="text" name="codigo_2fa" maxlength="7" inputmode="numeric" autocomplete="one-time-code" required>
    <button type="submit">Confirmar y entrar</button>
  </form>

  <p><a href="login.php">Cancelar</a></p>
</div>
</body>
</html>