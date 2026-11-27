<?php
/**
 * Protección contra CSRF con el patrón "token sincronizador":
 *  1. El servidor crea un token aleatorio y lo guarda en la sesión.
 *  2. Lo entrega dentro de cada formulario (campo oculto).
 *  3. Al recibir el POST compara el token recibido con el de la sesión.
 * Un sitio atacante no puede leer ese token (política del mismo origen),
 * así que no puede construir un formulario válido a nombre del usuario.
 */
class TokenCSRF
{
    const CLAVE = 'csrf_token';   // nombre en la sesión
    const CAMPO = 'csrf_token';   // nombre del campo oculto del formulario

    // Devuelve el token de la sesión; lo crea si todavía no existe
    public static function generar()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION[self::CLAVE])) {
            $_SESSION[self::CLAVE] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CLAVE];
    }

    // Campo oculto listo para pegar dentro de un <form>
    public static function campo()
    {
        return '<input type="hidden" name="' . self::CAMPO . '" value="'
             . htmlspecialchars(self::generar(), ENT_QUOTES, 'UTF-8') . '">';
    }

    // ¿El token recibido coincide con el de la sesión?
    public static function validar($token)
    {
        if (empty($_SESSION[self::CLAVE]) || !is_string($token)) {
            return false;
        }
        // hash_equals compara en tiempo constante (evita ataques de temporización)
        return hash_equals($_SESSION[self::CLAVE], $token);
    }

    // Valida el token que llegó por POST
    public static function validarPost()
    {
        return self::validar($_POST[self::CAMPO] ?? '');
    }

    // Si el token es inválido, rechaza la petición con 403 y detiene el script
    public static function exigir()
    {
        if (!self::validarPost()) {
            http_response_code(403);
            exit('<p style="font-family:Arial">Solicitud rechazada: token CSRF inválido o vencido. '
               . '<a href="javascript:history.back()">Volver</a></p>');
        }
    }

    // Descarta el token actual (el siguiente formulario generará uno nuevo)
    public static function renovar()
    {
        unset($_SESSION[self::CLAVE]);
    }
}