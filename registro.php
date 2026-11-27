<?php
session_start();
include("clases/mysql.inc.php");
include("clases/SanitizarEntrada.php");
include("clases/RegistroUsuario.php");
include("clases/TokenCSRF.php");

$registro = new RegistroUsuario(new mod_db('registro'), $_POST);
$mensaje  = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    TokenCSRF::exigir();
    if ($registro->registrar()) {
        // Guardado: se manda a escanear el QR
        $_SESSION['pendiente_qr'] = $registro->getValor('Usuario');
        header("location: configurar2fa.php");
        exit();
    }
    $mensaje = $registro->getError();
}

// Para volver a mostrar lo escrito si hubo un error
$nombre   = $registro->getValor('Nombre');
$apellido = $registro->getValor('Apellido');
$usuario  = $registro->getValor('Usuario');
$correo   = $registro->getValor('Correo');
$sexo     = $registro->getValor('Sexo');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Registro de Usuario</title>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; }
  .caja { max-width: 400px; margin: 30px auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
  label { display: block; margin-top: 12px; font-size: 14px; }
  input[type=text], input[type=email], input[type=password], select { width: 100%; padding: 8px; box-sizing: border-box; margin-top: 4px; }
  button { margin-top: 18px; width: 100%; padding: 10px; cursor: pointer; }
  .error { color: red; }
</style>
</head>
<body>
<div class="caja">
  <h2>Datos personales del usuario</h2>

  <?php if ($mensaje !== ""): ?>
    <p class="error"><?php echo htmlspecialchars($mensaje); ?></p>
  <?php endif; ?>

  <form method="post" action="registro.php">
    <?php echo TokenCSRF::campo(); ?>
    <label>Nombres
      <input type="text" name="nombre" value="<?php echo htmlspecialchars($nombre); ?>" required>
    </label>
    <label>Apellidos
      <input type="text" name="apellido" value="<?php echo htmlspecialchars($apellido); ?>" required>
    </label>
    <label>Usuario
      <input type="text" name="usuario" value="<?php echo htmlspecialchars($usuario); ?>" minlength="4" required>
    </label>
    <label>Email personal
      <input type="email" name="correo" value="<?php echo htmlspecialchars($correo); ?>" required>
    </label>
    <label>Sexo
      <select name="sexo" required>
        <option value="">-- Selecciona --</option>
        <option value="M" <?php echo $sexo === 'M' ? 'selected' : ''; ?>>Masculino</option>
        <option value="F" <?php echo $sexo === 'F' ? 'selected' : ''; ?>>Femenino</option>
      </select>
    </label>
    <label>Contraseña
      <input type="password" name="contrasena" minlength="8" required>
    </label>
    <label>Repetir contraseña
      <input type="password" name="contrasena2" minlength="8" required>
    </label>
    <button type="submit">Guardar</button>
  </form>

  <p><a href="login.php">Volver al login</a></p>
</div>
</body>
</html>