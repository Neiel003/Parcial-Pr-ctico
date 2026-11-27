<?php
// Solo con sesión iniciada
include("../comunes/bloque_Seguridad.php");
include("../clases/mysql.inc.php");

// Usuarios de MySQL que usa la aplicación (ninguno es root)
$perfiles = [
    'login'    => ['usuario' => 'app_login',    'uso' => 'Iniciar sesión y guardar el secreto 2FA'],
    'registro' => ['usuario' => 'app_registro', 'uso' => 'Registrar usuarios nuevos'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Privilegios de los usuarios de MySQL</title>
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; }
  .caja { max-width: 820px; margin: 30px auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
  pre { background: #1e1e1e; color: #d4d4d4; padding: 12px; border-radius: 6px; overflow-x: auto; white-space: pre-wrap; }
  .cmd { color: #9cdcfe; }
  h3 { margin-bottom: 4px; }
  .nota { color: #555; font-size: 14px; }
</style>
</head>
<body>
<div class="caja">
  <h2>Privilegios de los usuarios de la aplicación</h2>
  <p class="nota">La aplicación no usa el superusuario <code>root</code>. Cada parte se conecta con un usuario que solo tiene los permisos que necesita.</p>

  <p>Comando para ver los privilegios concedidos a un usuario:</p>
  <pre class="cmd">SHOW GRANTS FOR 'nombre_usuario'@'localhost';</pre>

  <?php foreach ($perfiles as $perfil => $info):
      $db  = new mod_db($perfil);
      $pdo = $db->getConexion();

      // Un usuario puede consultar sus propios privilegios sin ser administrador
      $conectado = $pdo->query("SELECT CURRENT_USER()")->fetchColumn();
      $grants    = $pdo->query("SHOW GRANTS FOR CURRENT_USER()")->fetchAll(PDO::FETCH_COLUMN);
  ?>
    <h3><?php echo htmlspecialchars($info['usuario']); ?></h3>
    <p class="nota">Uso: <?php echo htmlspecialchars($info['uso']); ?> &mdash; conectado como <strong><?php echo htmlspecialchars($conectado); ?></strong></p>
    <p class="nota">Comando: <code>SHOW GRANTS FOR '<?php echo htmlspecialchars($info['usuario']); ?>'@'localhost';</code></p>
    <pre><?php foreach ($grants as $g) { echo htmlspecialchars($g) . "\n"; } ?></pre>
  <?php endforeach; ?>

  <p><a href="PanelControl.php">Volver al panel</a></p>
</div>
</body>
</html>