<?php
class SanitizarEntrada {

    public static function limpiarCadena($cadena) {
        return trim(strip_tags($cadena));
    }

    // Nombres y apellidos: quita etiquetas y deja solo letras (con tildes),
    // espacios, apóstrofe, guion y punto. Colapsa espacios repetidos.
    public static function limpiarNombre($texto) {
        $texto = strip_tags(trim($texto));
        $texto = preg_replace('/[^\p{L}\s\'\-\.]/u', '', $texto) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $texto) ?? '');
    }

    // Usuario: solo letras, números, punto, guion y guion bajo.
    public static function limpiarUsuario($usuario) {
        $usuario = strip_tags(trim($usuario));
        return preg_replace('/[^A-Za-z0-9._-]/', '', $usuario) ?? '';
    }

    // Correo: elimina los caracteres no permitidos en una dirección de correo.
    public static function limpiarCorreo($correo) {
        return (string) filter_var(trim($correo), FILTER_SANITIZE_EMAIL);
    }

    // Sexo: lista blanca. Solo se acepta "M" o "F"; cualquier otro valor da "".
    public static function limpiarSexo($valor) {
        $valor = strtoupper(trim(strip_tags($valor)));
        return in_array($valor, ['M', 'F'], true) ? $valor : '';
    }

    // Secreto 2FA: solo caracteres base32 (A-Z y 2-7).
    public static function limpiarSecreto($secreto) {
        $secreto = strtoupper(trim($secreto));
        return preg_replace('/[^A-Z2-7]/', '', $secreto) ?? '';
    }

}
?>