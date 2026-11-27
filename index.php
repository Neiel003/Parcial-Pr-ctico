<?php
session_start();
include("clases/mysql.inc.php");
$db = new mod_db();

include("clases/SanitizarEntrada.php");
include("comunes/loginfunciones.php");
include("clases/objLoginAdmin.php");
include("clases/TokenCSRF.php");

$tolog = false;

if (isset($_POST["tolog"])) {
    $tolog = $_POST["tolog"];
}

if (isset($tolog) && ($tolog == "true") && ($_SERVER['REQUEST_METHOD'] === 'POST')) {
    TokenCSRF::exigir();
    $Usuario  = $_POST['usuario'];
    $ClaveKey = $_POST['contrasena'];

    echo "La dirección IP es " . $_SERVER['REMOTE_ADDR'];
    $ipRemoto = $_SERVER['REMOTE_ADDR'];

    $Logearme = new ValidacionLogin($Usuario, $ClaveKey, $ipRemoto, $db);

    if ($Logearme->logger()) {
        $Logearme->autenticar();

        if ($Logearme->getIntentoLogin()) {
            // Contraseña correcta: se registra el intento
            $Logearme->registrarIntentos();
            $tolog = false;

            // ¿Este usuario ya tiene 2FA configurado?
            $usuarioDB = $db->log($Logearme->getUsuario());

            if ($usuarioDB && !empty($usuarioDB->secret_2fa)) {
                // Ya tiene 2FA: debe escribir su código
                $_SESSION['pendiente_2fa'] = $Logearme->getUsuario();
                redireccionar("verificar2fa.php");
            } else {
                // Primer inicio de sesión: debe escanear el QR
                $_SESSION['pendiente_qr'] = $Logearme->getUsuario();
                redireccionar("configurar2fa.php");
            }

        } else {
            // Contraseña incorrecta: se registra y se devuelve al login
            $Logearme->registrarIntentos();
            $_SESSION["emsg"] = 1;
            redireccionar("login.php");
        }

    } else {
        $_SESSION["emsg"] = 1;
        redireccionar("login.php");
    }

} else {
    redireccionar("login.php");
}
?>