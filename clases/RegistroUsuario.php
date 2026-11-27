<?php
/**
 * Formulario de registro de datos.
 * Cada método hace UNA sola cosa; registrar() solo coordina a los demás.
 */
class RegistroUsuario
{
    private $db;            // conexión (perfil "registro", sin root)
    private $pdo;
    private $datos = [];    // datos ya sanitizados (las llaves son columnas de la tabla)
    private $clave  = "";
    private $clave2 = "";
    private $error  = "";

    public function __construct(mod_db $db, array $post)
    {
        $this->db  = $db;
        $this->pdo = $db->getConexion();
        $this->cargarDatos($post);
    }

    /* ---------- 1. Entrada de datos ---------- */

    // Sanitiza todo lo que llega del formulario
    private function cargarDatos(array $post)
    {
        $this->datos = [
            'Nombre'   => SanitizarEntrada::limpiarNombre($this->campo($post, 'nombre')),
            'Apellido' => SanitizarEntrada::limpiarNombre($this->campo($post, 'apellido')),
            'Sexo'     => SanitizarEntrada::limpiarSexo($this->campo($post, 'sexo')),
            'Usuario'  => SanitizarEntrada::limpiarUsuario($this->campo($post, 'usuario')),
            'Correo'   => SanitizarEntrada::limpiarCorreo($this->campo($post, 'correo')),
        ];
        // Misma limpieza que usa el login, para que la contraseña coincida al verificar
        $this->clave  = SanitizarEntrada::limpiarCadena($this->campo($post, 'contrasena'));
        $this->clave2 = SanitizarEntrada::limpiarCadena($this->campo($post, 'contrasena2'));
    }

    // Lee un campo del POST como texto (ignora arreglos u otros tipos)
    private function campo(array $post, $nombre)
    {
        return (isset($post[$nombre]) && is_string($post[$nombre])) ? $post[$nombre] : '';
    }

    /* ---------- 2. Validaciones (una por método) ---------- */

    private function camposCompletos()
    {
        return $this->datos['Nombre']   !== ''
            && $this->datos['Apellido'] !== ''
            && $this->datos['Usuario']  !== ''
            && $this->datos['Correo']   !== ''
            && $this->clave !== '';
    }

    private function usuarioValido()
    {
        return preg_match('/^[A-Za-z0-9._-]{4,50}$/', $this->datos['Usuario']) === 1;
    }

    private function correoValido()
    {
        return filter_var($this->datos['Correo'], FILTER_VALIDATE_EMAIL) !== false;
    }

    private function sexoValido()
    {
        return $this->datos['Sexo'] !== '';
    }

    private function claveValida()
    {
        return strlen($this->clave) >= 8;
    }

    private function clavesCoinciden()
    {
        return $this->clave === $this->clave2;
    }

    /* ---------- 3. Consultas a la base de datos ---------- */

    private function existeValor($columna, $valor)
    {
        if (!in_array($columna, ['Usuario', 'Correo'], true)) {
            return false;
        }
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE $columna = :valor");
        $stmt->execute([':valor' => $valor]);
        return $stmt->fetchColumn() > 0;
    }

    private function usuarioExiste()
    {
        return $this->existeValor('Usuario', $this->datos['Usuario']);
    }

    private function correoExiste()
    {
        return $this->existeValor('Correo', $this->datos['Correo']);
    }

    /* ---------- 4. Guardado ---------- */

    private function generarHash()
    {
        return password_hash($this->clave, PASSWORD_BCRYPT, ['cost' => 13]);
    }

    private function guardar()
    {
        $fila = $this->datos;
        $fila['HashMagic'] = $this->generarHash();
        // secret_2fa queda en NULL: se guarda al confirmar el QR
        return $this->db->insertSeguro('usuarios', $fila);
    }

    /* ---------- 5. Coordinación ---------- */

    private function fallar($mensaje)
    {
        $this->error = $mensaje;
        return false;
    }

    private function validarDuplicados()
    {
        $usuarioRepetido = $this->usuarioExiste();
        $correoRepetido  = $this->correoExiste();

        if ($usuarioRepetido && $correoRepetido) {
            return $this->fallar("Ese usuario y ese correo ya están registrados.");
        }
        if ($usuarioRepetido) {
            return $this->fallar("Ese usuario ya está registrado. Elige otro nombre de usuario.");
        }
        if ($correoRepetido) {
            return $this->fallar("Ese correo ya está registrado. ¿Ya tienes una cuenta?");
        }
        return true;
    }

    public function validar()
    {
        if (!$this->camposCompletos()) return $this->fallar("Todos los campos son obligatorios.");
        if (!$this->usuarioValido())   return $this->fallar("El usuario debe tener 4 a 50 caracteres (letras, números, punto, guion).");
        if (!$this->correoValido())    return $this->fallar("El correo electrónico no es válido.");
        if (!$this->sexoValido())      return $this->fallar("Selecciona un sexo válido.");
        if (!$this->claveValida())     return $this->fallar("La contraseña debe tener al menos 8 caracteres.");
        if (!$this->clavesCoinciden()) return $this->fallar("Las contraseñas no coinciden.");
        return $this->validarDuplicados();
    }

    public function registrar()
    {
        if (!$this->validar()) {
            return false;
        }
        if (!$this->guardar()) {
            return $this->fallar("No se pudo registrar el usuario.");
        }
        return true;
    }

    /* ---------- 6. Salida ---------- */

    public function getError()
    {
        return $this->error;
    }

    // Valor ya sanitizado, para volver a mostrarlo en el formulario
    public function getValor($campo)
    {
        return $this->datos[$campo] ?? '';
    }
}