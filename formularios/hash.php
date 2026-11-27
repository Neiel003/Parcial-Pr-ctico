<?php
// Solo con sesión iniciada
include("../comunes/bloque_Seguridad.php");
include("../clases/SanitizarEntrada.php");
include("../clases/HashPassword.php");
include("../clases/TokenCSRF.php");

$hasher = new HashPassword();   // costo 13, igual que el registro

$hashGenerado = "";
$info         = [];
$resultado    = null;   // true = coincide, false = no coincide
$mensaje      = "";
$accion       = "";

// Lee un campo del POST como texto (ignora arreglos u otros tipos)
function postTexto($nombre)
{
    return (isset($_POST[$nombre]) && is_string($_POST[$nombre])) ? $_POST[$nombre] : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    TokenCSRF::exigir();   // rechaza la petición si el token CSRF no coincide
    $accion = postTexto('accion');
    // Misma limpieza que usa el login para la contraseña
    $clave  = SanitizarEntrada::limpiarCadena(postTexto('clave'));

    if ($clave === '') {
        $mensaje = "Escribe una contraseña.";
    } elseif ($accion === 'generar') {
        $hashGenerado = $hasher->generar($clave);
        $info         = $hasher->informacion($hashGenerado);
    } elseif ($accion === 'validar') {
        $hashIngresado = trim(postTexto('hash'));
        if (!$hasher->esHashValido($hashIngresado)) {
            $mensaje = "El hash no tiene un formato bcrypt válido.";
        } else {
            $resultado = $hasher->validar($clave, $hashIngresado);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Generar y validar hash</title>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; }
  .caja { max-width: 720px; margin: 30px auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
  fieldset { margin: 18px 0; border: 1px solid #ccc; border-radius: 6px; padding: 14px; }
  label { display: block; margin-top: 10px; font-size: 14px; }
  input[type=text], input[type=password], textarea { width: 100%; padding: 8px; box-sizing: border-box; margin-top: 4px; font-family: monospace; }
  button { margin-top: 12px; padding: 8px 18px; cursor: pointer; }
  code { display: block; background: #1e1e1e; color: #9cdcfe; padding: 10px; border-radius: 6px; word-break: break-all; margin-top: 10px; }
  .ok { color: green; font-weight: bold; }
  .error { color: red; font-weight: bold; }
  .nota { color: #555; font-size: 14px; }
</style>
</head>
<body>
<div class="caja">
  <h2>Generar y validar hash de contraseña</h2>
  <p class="nota">Algoritmo bcrypt, costo <?php echo (int) $hasher->getCosto(); ?>. Cada vez que generas un hash de la misma contraseña obtienes uno distinto (por la "sal" aleatoria), y todos se validan correctamente.</p>

  <?php if ($mensaje !== ""): ?>
    <p class="error"><?php echo htmlspecialchars($mensaje); ?></p>
  <?php endif; ?>

  <fieldset>
    <legend><strong>1. Generar hash</strong></legend>
    <form method="post" action="hash.php">
      <?php echo TokenCSRF::campo(); ?>
      <input type="hidden" name="accion" value="generar">
      <label>Contraseña
        <input type="password" name="clave" autocomplete="off" required>
      </label>
      <button type="submit">Generar hash</button>
    </form>

    <?php if ($hashGenerado !== ""): ?>
      <code><?php echo htmlspecialchars($hashGenerado); ?></code>
      <p class="nota">Algoritmo: <?php echo htmlspecialchars($info['algoName'] ?? ''); ?> |
         Costo: <?php echo (int) ($info['options']['cost'] ?? 0); ?> |
         Longitud: <?php echo strlen($hashGenerado); ?> caracteres</p>
    <?php endif; ?>
  </fieldset>

  <fieldset>
    <legend><strong>2. Validar hash</strong></legend>
    <form method="post" action="hash.php">
      <?php echo TokenCSRF::campo(); ?>
      <input type="hidden" name="accion" value="validar">
      <label>Contraseña
        <input type="password" name="clave" autocomplete="off" required>
      </label>
      <label>Hash a comparar
        <textarea name="hash" rows="3" required></textarea>
      </label>
      <button type="submit">Validar</button>
    </form>

    <?php if ($resultado === true): ?>
      <p class="ok">✔ La contraseña coincide con el hash.</p>
    <?php elseif ($resultado === false): ?>
      <p class="error">✘ La contraseña NO coincide con el hash.</p>
    <?php endif; ?>
  </fieldset>

  <p><a href="PanelControl.php">Volver al panel</a></p>
</div>
</body>
</html>