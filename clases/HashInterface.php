<?php
/**
 * Contrato que debe cumplir cualquier clase que maneje hashes de contraseñas.
 */
interface HashInterface
{
    // Devuelve el hash de una contraseña
    public function generar($clave);

    // Indica si la contraseña corresponde a ese hash
    public function validar($clave, $hash);
}