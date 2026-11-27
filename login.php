<?PHP
session_start();
$emsg = $_SESSION["emsg"] ?? null;   // mensaje de error del intento anterior
session_destroy();                   // cierra cualquier sesión previa
session_start();                     // sesión nueva y vacía, donde vivirá el token
if ($emsg !== null) {
    $_SESSION["emsg"] = $emsg;       // se conserva para mostrarlo en el formulario
}
include("clases/TokenCSRF.php");
include("login_form.php");
?>