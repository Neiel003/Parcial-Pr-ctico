<?php
session_start();
require 'vendor/autoload.php';
include("clases/mysql.inc.php");

use Sonata\GoogleAuthenticator\GoogleAuthenticator;

// Solo llega aquí quien ya pasó usuario y contraseña (index.php)
if (empty($_SESSION['pendiente_2fa'])) {
    header("location: login.php");
    exit();
}

$db = new mod_db();
$usuario = $db->log($_SESSION['pendiente_2fa']);

if (!$usuario || empty($usuario->secret_2fa)) {
    unset($_SESSION['pendiente_2fa']);
    header("location: login.php");
    exit();
}

$mensaje = "";
$maxIntentos = 5;
if (!isset($_SESSION['intentos_2fa'])) {
    $_SESSION['intentos_2fa'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Demasiados intentos fallidos: se cancela el inicio de sesión
    if ($_SESSION['intentos_2fa'] >= $maxIntentos) {
        unset($_SESSION['pendiente_2fa'], $_SESSION['intentos_2fa']);
        header("location: login.php");
        exit();
    }

    // Solo dígitos (por si el usuario escribe un espacio: "123 456")
    $codigo_usuario = preg_replace('/\D/', '', $_POST['codigo_2fa'] ?? '');

    $g = new GoogleAuthenticator();
    $secret = $usuario->secret_2fa;

    if (strlen($codigo_usuario) === 6 && $g->checkCode($secret, $codigo_usuario)) {
        // Código válido: ahora sí se concede el acceso completo
        $_SESSION['autenticado'] = "SI";
                $_SESSION['verificacion_2fa'] = "SI";
        $_SESSION['Usuario'] = $usuario->Usuario;
        unset($_SESSION['pendiente_2fa'], $_SESSION['intentos_2fa']);
        header("location: formularios/PanelControl.php");
        exit();
    } else {
        $_SESSION['intentos_2fa']++;
        $restantes = $maxIntentos - $_SESSION['intentos_2fa'];
        $mensaje = "Código incorrecto. Intentos restantes: " . max($restantes, 0);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Verificación en dos pasos</title>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; }
  .caja { max-width: 360px; margin: 60px auto; background: #fff; padding: 24px; border-radius: 8px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
  input[type=text] { width: 100%; padding: 10px; font-size: 22px; text-align: center; letter-spacing: 6px; box-sizing: border-box; }
  button { margin-top: 14px; width: 100%; padding: 10px; cursor: pointer; }
  .error { color: red; }
</style>
</head>
<body>
<div class="caja">
  <h2>Verificación en dos pasos</h2>
  <p>Abre <strong>Google Authenticator</strong> e ingresa el código de 6 dígitos de <strong>MiSistema</strong>.</p>

  <?php if ($mensaje !== ""): ?>
    <p class="error"><?php echo htmlspecialchars($mensaje); ?></p>
  <?php endif; ?>

  <form method="post" action="verificar2fa.php">
    <input type="text" name="codigo_2fa" maxlength="7" inputmode="numeric" autocomplete="one-time-code" autofocus required>
    <button type="submit">Verificar</button>
  </form>

  <p><a href="login.php">Cancelar</a></p>
</div>
</body>
</html>