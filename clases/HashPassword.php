<?php
require_once __DIR__ . '/HashInterface.php';

/**
 * Genera y valida hashes bcrypt. Cada método hace una sola cosa.
 */
class HashPassword implements HashInterface
{
    private $costo;

    // Costo 13: el mismo que usa el registro de usuarios
    public function __construct($costo = 13)
    {
        $this->costo = (int) $costo;
    }

    public function generar($clave)
    {
        return password_hash($clave, PASSWORD_BCRYPT, ['cost' => $this->costo]);
    }

    public function validar($clave, $hash)
    {
        return password_verify($clave, $hash);
    }

    // ¿Tiene el formato de un hash bcrypt ($2y$13$ + 53 caracteres)?
    public function esHashValido($hash)
    {
        return preg_match('/^\$2y\$\d{2}\$[.\/A-Za-z0-9]{53}$/', $hash) === 1;
    }

    // Algoritmo y costo con los que se generó un hash
    public function informacion($hash)
    {
        return password_get_info($hash);
    }

    public function getCosto()
    {
        return $this->costo;
    }
}