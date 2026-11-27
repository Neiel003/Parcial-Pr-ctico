<h3 align="center">UNIVERSIDAD TECNOLÓGICA DE PANAMÁ</h3>

<p align="center">
  Facultad de Ingeniería en Sistemas<br>
  Campus Víctor Levis Sasso<br>
  Asignatura: Desarrollo Web<br>
  Laboratorio de Autenticación de Dos Factores (2FA) en PHP<br>
  <strong>Profesora:</strong> Ing. Irina Fong<br><br>
  <strong>Integrante:</strong><br>
  Vasti Legaspi<br><br>
  <strong>Período académico:</strong> II semestre de 2026
</p>

---

# 📑 Índice
1. [📖 Introducción](#s1)
2. [🎯 Objetivos](#s2)
3. [💻 Descripción del proyecto](#s3)
4. [⚙️ Instalación y configuración](#s4)
5. [🗄️ Base de datos](#s5)
6. [🔄 Flujo de autenticación](#s6)
7. [🖼️ Pruebas de funcionamiento](#s7)
8. [🔐 Documentación técnica de las clases](#s8)
   - [🧹 8.1. SanitizarEntrada.php](#s8-1)
   - [📝 8.2. RegistroUsuario.php](#s8-2)
   - [🔑 8.3. HashInterface.php y HashPassword.php](#s8-3)
   - [🛡️ 8.4. TokenCSRF.php](#s8-4)
   - [🗃️ 8.5. mysql.inc.php](#s8-5)
   - [📲 8.6. configurar2fa.php y verificar2fa.php](#s8-6)
   - [🚪 8.7. bloque_Seguridad.php](#s8-7)
9. [⚠️ Consideraciones de seguridad](#s9)
10. [📚 Referencias](#s10)
11. [💭 Conclusión personal](#s11)

---

<a id="s1"></a>

# 1. 📖 Introducción

Un sistema que protege el acceso únicamente con usuario y contraseña depende de un solo factor: si esa contraseña se filtra, quien la tenga puede entrar. La autenticación de dos factores (2FA) agrega un segundo factor, algo que solo la persona posee, como el código temporal que genera una aplicación en su teléfono.

Este proyecto parte de un sistema de login en PHP y MySQL y le incorpora 2FA con códigos TOTP (*Time-Based One-Time Password*) compatibles con Google Authenticator. Además, se aplican varias prácticas de seguridad: usuarios de base de datos con privilegios mínimos, sanitización de datos, contraseñas con hash bcrypt, tokens anti-CSRF y programación orientada a objetos.

<a id="s2"></a>

# 2. 🎯 Objetivos

- Comprender la importancia de la autenticación de dos factores y aprender a implementarla en un sistema de login con PHP, MySQL y Google Authenticator.
- Aplicar el principio de mínimo privilegio en el acceso a la base de datos, sin utilizar el superusuario.
- Validar y sanitizar los datos que ingresa el usuario, y proteger los formularios contra ataques CSRF.
- Organizar la lógica del sistema con programación orientada a objetos, con clases de una sola responsabilidad.

<a id="s3"></a>

# 3. 💻 Descripción del proyecto

El sistema permite registrar usuarios, iniciar sesión y entrar al panel solo después de superar **dos fases**: usuario y contraseña, y luego el código de 6 dígitos de Google Authenticator.

**Funcionalidades implementadas:**

- Registro de usuarios con validaciones (campos requeridos, correo válido, contraseñas coincidentes, usuario y correo no duplicados, con mensajes específicos).
- Generación de un secreto 2FA por usuario y de su código QR.
- Login en dos pasos y una segunda variable de sesión que confirma que la fase del código fue exitosa.
- Registro de cada intento de inicio de sesión en la tabla `intentos_login`.
- Conexión a MySQL con dos usuarios de mínimo privilegio y una pantalla que muestra sus privilegios.
- Clase de sanitización con métodos estáticos y clase del formulario de registro.
- Interfaz para generar y validar hashes bcrypt.
- Protección anti-CSRF en todos los formularios.

## 3.1. 🔩 Tecnologías utilizadas

- **PHP 8.3:** lenguaje del proyecto (con PDO para la conexión).
- **MySQL:** base de datos `company_info_2026`.
- **WAMP / Apache:** servidor local.
- **Composer:** gestor de dependencias.
- **sonata-project/google-authenticator:** librería que implementa TOTP.
- **Google Authenticator:** aplicación móvil que genera los códigos.
- **bcrypt (`password_hash`):** hash de contraseñas con costo 13.
- **GitHub:** almacenamiento del proyecto.

## 3.2. 📁 Estructura del proyecto

```
EjemploLogin/
├── index.php                   # Procesa el login (usuario y contraseña)
├── login.php                   # Abre sesión nueva y muestra el login
├── login_form.php              # Formulario de login
├── registro.php                # Formulario de registro
├── configurar2fa.php           # QR y confirmación del primer código
├── verificar2fa.php            # Segundo paso del login (código TOTP)
├── salir.php                   # Cierre de sesión
├── composer.json
├── clases/
│   ├── mysql.inc.php           # Conexión PDO con usuarios de mínimo privilegio
│   ├── objLoginAdmin.php       # ValidacionLogin: valida contraseña y registra intentos
│   ├── SanitizarEntrada.php    # Métodos estáticos de sanitización
│   ├── RegistroUsuario.php     # Clase del formulario de registro
│   ├── HashInterface.php       # Contrato del hash
│   ├── HashPassword.php        # Genera y valida hashes bcrypt
│   └── TokenCSRF.php           # Tokens anti-CSRF
├── comunes/
│   ├── bloque_Seguridad.php    # Candado de las páginas internas
│   └── loginfunciones.php
└── formularios/
    ├── PanelControl.php        # Panel principal
    ├── privilegios.php         # Muestra los privilegios de los usuarios de MySQL
    └── hash.php                # Interfaz para generar y validar hashes
```

<a id="s4"></a>

# 4. ⚙️ Instalación y configuración

**Requisitos:** WAMP (o XAMPP) con PHP 8.x, MySQL, Composer y la aplicación Google Authenticator en el teléfono.

1. Copiar la carpeta del proyecto en `C:\wamp64\www\EjemploLogin`.
2. Instalar las dependencias desde la raíz del proyecto:

   ```bash
   composer install
   ```

   Si se parte de cero, la librería se instala con:

   ```bash
   composer require sonata-project/google-authenticator
   ```

3. Crear la base de datos `company_info_2026` y ejecutar el script de la sección 5.
4. Revisar en `clases/mysql.inc.php` que el nombre de la base y las credenciales de los perfiles coincidan con los usuarios creados.
5. Abrir en el navegador `http://localhost/EjemploLogin/login.php`.

**Páginas principales:**

| Página | URL |
|---|---|
| Login | `http://localhost/EjemploLogin/login.php` |
| Registro | `http://localhost/EjemploLogin/registro.php` |
| Panel | `http://localhost/EjemploLogin/formularios/PanelControl.php` |
| Privilegios | `http://localhost/EjemploLogin/formularios/privilegios.php` |
| Hash | `http://localhost/EjemploLogin/formularios/hash.php` |

<a id="s5"></a>

# 5. 🗄️ Base de datos

## 5.1. Tablas

```sql
CREATE TABLE `usuarios` (
  `Nombre`      VARCHAR(150) NOT NULL,
  `Apellido`    VARCHAR(150) NOT NULL,
  `Sexo`        ENUM('M','F') NOT NULL,
  `Usuario`     VARCHAR(150) NOT NULL,
  `Correo`      VARCHAR(150) NOT NULL,
  `HashMagic`   VARCHAR(150) NOT NULL,
  `secret_2fa`  VARCHAR(255) NULL,
  `FechaSistema` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id`          INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  UNIQUE (`Usuario`),
  UNIQUE (`Correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `intentos_login` (
  `id`                 INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `Usuario`            VARCHAR(150) NOT NULL,
  `ipRemoto`           VARCHAR(45)  NOT NULL,
  `deteccion_anomalia` TINYINT(1)   NOT NULL DEFAULT 0,
  `fecha`              DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

- **`usuarios`:** guarda los datos personales, el hash bcrypt de la contraseña (`HashMagic`) y el secreto 2FA (`secret_2fa`), que queda en `NULL` hasta que el usuario confirma su primer código.
- **`intentos_login`:** registra cada intento. `deteccion_anomalia` vale `1` si la contraseña fue correcta y `0` si fue incorrecta.

## 5.2. Usuarios de MySQL con privilegios mínimos

La aplicación no utiliza `root`. Cada parte se conecta con un usuario que solo tiene los permisos que necesita:

```sql
CREATE USER 'app_login'@'localhost'    IDENTIFIED BY 'Login#2026';
CREATE USER 'app_registro'@'localhost' IDENTIFIED BY 'Registro#2026';

-- app_login: iniciar sesión, guardar el secreto 2FA y registrar intentos
GRANT SELECT ON company_info_2026.usuarios TO 'app_login'@'localhost';
GRANT UPDATE (secret_2fa) ON company_info_2026.usuarios TO 'app_login'@'localhost';
GRANT INSERT ON company_info_2026.intentos_login TO 'app_login'@'localhost';

-- app_registro: crear cuentas nuevas
GRANT SELECT, INSERT ON company_info_2026.usuarios TO 'app_registro'@'localhost';

FLUSH PRIVILEGES;
```

Comando para ver los privilegios concedidos a un usuario:

```sql
SHOW GRANTS FOR 'app_login'@'localhost';
```

> Las contraseñas de este laboratorio son de demostración. En un sistema real deben cambiarse y no publicarse en el repositorio.

<a id="s6"></a>

# 6. 🔄 Flujo de autenticación

```mermaid
flowchart TD
    A["login.php"] --> B["index.php valida usuario y contraseña"]
    B -- "incorrecta" --> A
    B -- "correcta" --> C{"¿Tiene secret_2fa?"}
    C -- "No" --> D["configurar2fa.php: QR y primer código"]
    C -- "Sí" --> E["verificar2fa.php: código TOTP"]
    D -- "código válido" --> F["autenticado = SI y verificacion_2fa = SI"]
    E -- "código válido" --> F
    F --> G["PanelControl.php"]
```

1. El usuario escribe su usuario y contraseña en `login.php`.
2. `index.php` verifica la contraseña con `password_verify` y registra el intento en `intentos_login`.
3. Si el usuario **no tiene 2FA**, va a `configurar2fa.php`: escanea el QR y confirma con su primer código. Solo entonces el secreto se guarda en `secret_2fa`.
4. Si el usuario **ya tiene 2FA**, va a `verificar2fa.php` y escribe el código de 6 dígitos.
5. Con el código correcto se crean **dos variables de sesión**: `autenticado` (fase 1) y `verificacion_2fa` (fase 2, que confirma que la solicitud del código fue exitosa).
6. Las páginas internas exigen **las dos** variables; sin ellas, el usuario vuelve al login.

El registro de un usuario nuevo lleva directamente a `configurar2fa.php`, de modo que el QR se muestra en el momento de crear la cuenta.

<a id="s7"></a>

# 7. 🖼️ Pruebas de funcionamiento

## 7.1. Privilegios mínimos en MySQL

**Descripción:** pantalla `formularios/privilegios.php`.

**Resultado esperado:** muestra el comando `SHOW GRANTS FOR 'nombre_usuario'@'localhost';` y, para `app_login` y `app_registro`, el usuario con el que se conectó (nunca `root`) y sus permisos.


## 7.2. Registro de usuario con validaciones

**Descripción:** pantalla `registro.php`.

**Resultado esperado:** al enviar datos incorrectos aparece un mensaje específico (campos obligatorios, correo inválido, contraseñas distintas, usuario repetido o correo repetido). Con datos correctos, el usuario se guarda y se redirige al QR.


## 7.3. Código QR

**Descripción:** pantalla `configurar2fa.php`.

**Resultado esperado:** se muestra el QR para Google Authenticator, la clave en texto y un campo para confirmar el primer código.


## 7.4. Verificación en dos pasos

**Descripción:** pantalla `verificar2fa.php`.

**Resultado esperado:** después de la contraseña se solicita el código de 6 dígitos. Con un código correcto se entra al panel; con uno incorrecto se muestra "Código incorrecto" y se descuentan los intentos restantes.


## 7.5. Generación y validación de hash

**Descripción:** pantalla `formularios/hash.php`.

**Resultado esperado:** al generar el hash de una contraseña se obtiene una cadena que empieza con `$2y$13$`, con algoritmo bcrypt, costo 13 y 60 caracteres. Al validar, indica si la contraseña coincide con el hash.


## 7.6. Protección anti-CSRF

**Descripción:** envío de un formulario sin token o desde una página externa.

**Resultado esperado:** el servidor responde "Solicitud rechazada: token CSRF inválido o vencido." y no se crea ningún dato.


## 7.7. Tablas de la base de datos

**Descripción:** contenido de `usuarios` e `intentos_login` en phpMyAdmin.

**Resultado esperado:** `usuarios` con los datos completos, el hash bcrypt y el secreto 2FA; `intentos_login` con intentos fallidos (`0`) y exitosos (`1`).


---

<a id="s8"></a>

# 8. 🔐 Documentación técnica de las clases

<a id="s8-1"></a>

## 8.1. 🧹 SanitizarEntrada.php

Clase con métodos estáticos que limpian los datos antes de usarlos. Un método estático se puede llamar directamente con `SanitizarEntrada::metodo()`, sin crear un objeto.

| Método | Campo | Qué hace |
|---|---|---|
| `limpiarCadena` | Contraseña | Quita espacios y etiquetas HTML |
| `limpiarNombre` | Nombre y apellido | Deja solo letras (con tildes), espacios, apóstrofe, guion y punto |
| `limpiarUsuario` | Usuario | Deja solo letras, números, punto, guion y guion bajo |
| `limpiarCorreo` | Correo | Aplica `FILTER_SANITIZE_EMAIL` |
| `limpiarSexo` | Sexo | Lista blanca: solo acepta `M` o `F` |
| `limpiarSecreto` | Secreto 2FA | Deja solo caracteres base32 (A-Z y 2-7) |

```php
public static function limpiarNombre($texto) {
    $texto = strip_tags(trim($texto));
    $texto = preg_replace('/[^\p{L}\s\'\-\.]/u', '', $texto) ?? '';
    return trim(preg_replace('/\s+/u', ' ', $texto) ?? '');
}

public static function limpiarSexo($valor) {
    $valor = strtoupper(trim(strip_tags($valor)));
    return in_array($valor, ['M', 'F'], true) ? $valor : '';
}
```

`limpiarNombre` quita las etiquetas y los caracteres no permitidos. `limpiarSexo` solo devuelve `M` o `F`; cualquier otro valor queda vacío. El hash no se sanitiza, porque lo genera el servidor.

<a id="s8-2"></a>

## 8.2. 📝 RegistroUsuario.php

Clase del formulario de registro. Cada método hace **una sola cosa**, y `registrar()` solo coordina a los demás.

| Grupo | Métodos |
|---|---|
| Entrada | `cargarDatos()`, `campo()` |
| Validaciones | `camposCompletos()`, `usuarioValido()`, `correoValido()`, `sexoValido()`, `claveValida()`, `clavesCoinciden()` |
| Base de datos | `existeValor()`, `usuarioExiste()`, `correoExiste()` |
| Guardado | `generarHash()`, `guardar()` |
| Coordinación | `validarDuplicados()`, `validar()`, `registrar()`, `fallar()` |
| Salida | `getError()`, `getValor()` |

```php
public function validar()
{
    if (!$this->camposCompletos()) return $this->fallar("Todos los campos son obligatorios.");
    if (!$this->usuarioValido())   return $this->fallar("El usuario debe tener 4 a 50 caracteres ...");
    if (!$this->correoValido())    return $this->fallar("El correo electrónico no es válido.");
    if (!$this->sexoValido())      return $this->fallar("Selecciona un sexo válido.");
    if (!$this->claveValida())     return $this->fallar("La contraseña debe tener al menos 8 caracteres.");
    if (!$this->clavesCoinciden()) return $this->fallar("Las contraseñas no coinciden.");
    return $this->validarDuplicados();
}

public function registrar()
{
    if (!$this->validar()) return false;
    if (!$this->guardar()) return $this->fallar("No se pudo registrar el usuario.");
    return true;
}
```

`validarDuplicados()` consulta por separado el usuario y el correo, para poder informar cuál de los dos está repetido. Todas las consultas usan sentencias preparadas.

<a id="s8-3"></a>

## 8.3. 🔑 HashInterface.php y HashPassword.php

`HashInterface` es el contrato: define qué métodos debe tener una clase que maneje hashes. `HashPassword` lo implementa con bcrypt.

```php
interface HashInterface
{
    public function generar($clave);
    public function validar($clave, $hash);
}

class HashPassword implements HashInterface
{
    public function generar($clave)
    {
        return password_hash($clave, PASSWORD_BCRYPT, ['cost' => $this->costo]);
    }

    public function validar($clave, $hash)
    {
        return password_verify($clave, $hash);
    }
}
```

- `generar()` crea el hash con una sal aleatoria, por lo que la misma contraseña produce un hash distinto cada vez.
- `validar()` comprueba una contraseña contra un hash.
- `esHashValido()` verifica el formato bcrypt y `informacion()` devuelve el algoritmo y el costo.

La interfaz de usuario está en `formularios/hash.php`.

<a id="s8-4"></a>

## 8.4. 🛡️ TokenCSRF.php

Implementa el patrón de **token sincronizador**: el servidor crea un token aleatorio, lo guarda en la sesión y lo entrega dentro de cada formulario. Al recibir el POST compara ambos valores. Una página de un atacante no puede leer el token, así que no puede construir una petición válida.

```php
public static function generar()
{
    if (empty($_SESSION[self::CLAVE])) {
        $_SESSION[self::CLAVE] = bin2hex(random_bytes(32));
    }
    return $_SESSION[self::CLAVE];
}

public static function validar($token)
{
    if (empty($_SESSION[self::CLAVE]) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION[self::CLAVE], $token);
}

public static function exigir()
{
    if (!self::validarPost()) {
        http_response_code(403);
        exit('Solicitud rechazada: token CSRF inválido o vencido.');
    }
}
```

- `random_bytes(32)` genera 32 bytes aleatorios criptográficamente seguros.
- `hash_equals()` compara en tiempo constante, lo que evita ataques de temporización.
- Cada formulario incluye `<?php echo TokenCSRF::campo(); ?>` y cada receptor llama a `TokenCSRF::exigir();`.

<a id="s8-5"></a>

## 8.5. 🗃️ mysql.inc.php

Clase `mod_db`, que se conecta con PDO. El parámetro `$perfil` elige con qué usuario de MySQL se conecta, y nunca se usa `root`:

```php
public function __construct($perfil = 'login')
{
    $perfiles = [
        'login'    => ['user' => 'app_login',    'pass' => 'Login#2026'],
        'registro' => ['user' => 'app_registro', 'pass' => 'Registro#2026'],
    ];
    if (!isset($perfiles[$perfil])) {
        $perfil = 'login';
    }
    $sql_user = $perfiles[$perfil]['user'];
    $sql_pass = $perfiles[$perfil]['pass'];
    // ... conexión PDO
}
```

El registro usa `new mod_db('registro')` y el resto del sistema usa `new mod_db()`. El método `insertSeguro()` inserta con sentencias preparadas.

<a id="s8-6"></a>

## 8.6. 📲 configurar2fa.php y verificar2fa.php

**`configurar2fa.php`** se muestra a quien se registra o entra por primera vez. Genera el secreto, arma la URI estándar y dibuja el QR:

```php
$g = new GoogleAuthenticator();
$_SESSION['secret_temp'] = $g->generateSecret();

$otpauth = 'otpauth://totp/' . rawurlencode($app . ':' . $usuario->Correo)
         . '?secret=' . $secret
         . '&issuer=' . rawurlencode($app);
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($otpauth);
```

El secreto queda temporal en la sesión y **solo se guarda en `secret_2fa` cuando el usuario escribe un código válido**. Así nadie queda bloqueado por registrarse sin escanear el QR.

**`verificar2fa.php`** se muestra a quien ya tiene 2FA. Valida el código con la librería:

```php
if (strlen($codigo_usuario) === 6 && $g->checkCode($secret, $codigo_usuario)) {
    $_SESSION['autenticado'] = "SI";
    $_SESSION['verificacion_2fa'] = "SI";
    // ...
}
```

Limita a 5 los intentos fallidos y, al agotarlos, cancela el inicio de sesión.

<a id="s8-7"></a>

## 8.7. 🚪 bloque_Seguridad.php

Es el candado que se incluye al inicio de las páginas internas. Exige las **dos** variables de sesión, la de la contraseña y la del código:

```php
if (($_SESSION['autenticado'] ?? '') != "SI" || ($_SESSION['verificacion_2fa'] ?? '') != "SI") {
    // destruye la sesión y redirige a ../login.php
}
```

Como `verificacion_2fa` solo se crea después de un código correcto, no se puede llegar al panel con la contraseña sola.

---

<a id="s9"></a>

# 9. ⚠️ Consideraciones de seguridad

- **Contraseñas:** se guardan con bcrypt (costo 13), nunca en texto plano.
- **Inyección SQL:** todas las consultas usan sentencias preparadas.
- **Mínimo privilegio:** `app_login` y `app_registro` tienen solo los permisos necesarios y no pueden borrar ni modificar datos fuera de su función.
- **XSS:** todo lo que se muestra en pantalla pasa por `htmlspecialchars`.
- **CSRF:** todos los formularios llevan token y los receptores lo exigen.
- **Código QR externo:** la imagen del QR la genera el servicio `api.qrserver.com`, que recibe el secreto 2FA para dibujarlo. Es lo que propone la guía del laboratorio; en un sistema real el QR debe generarse en el propio servidor.
- **Credenciales en el código:** las contraseñas de los usuarios de MySQL están escritas en `mysql.inc.php` solo por ser un laboratorio. En un sistema real deben leerse de variables de entorno y no subirse al repositorio.
- **Carpeta `vendor/`:** se genera con `composer install`, por lo que no es necesario versionarla.

<a id="s10"></a>

# 10. 📚 Referencias

- Guía de laboratorio: *Implementación de Autenticación de Dos Factores (2FA) en PHP*, Ing. Irina Fong, UTP.
- NelkoDev. *Implementando autenticación de dos factores en PHP: una guía integral*. https://nelkodev.com/php/implementando-autenticacion-de-dos-factores-enphp-una-guia-integral/
- sonata-project/google-authenticator. https://github.com/sonata-project/GoogleAuthenticator
- OWASP. *Cross-Site Request Forgery Prevention Cheat Sheet*. https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- Manual de PHP: `password_hash`, `password_verify`, `random_bytes`, `hash_equals`. https://www.php.net/manual/es/

<a id="s11"></a>

# 11. 💭 Conclusión personal

## 11.1. Conclusión de Vasti Legaspi

Este proyecto me mostró que proteger un login va mucho más allá de comparar una contraseña. Implementar el 2FA me ayudó a entender cómo el servidor y el teléfono comparten un secreto y producen el mismo código temporal sin comunicarse entre sí, y por qué conviene guardar el secreto solo después de que el usuario confirma que escaneó el QR.

También aprendí que cada capa de seguridad resuelve un problema distinto: los usuarios de MySQL con privilegios mínimos limitan el daño si algo falla, las sentencias preparadas evitan la inyección SQL, el hash bcrypt protege las contraseñas guardadas y el token CSRF impide que otra página envíe formularios en nombre del usuario. Organizar el código en clases con métodos de una sola responsabilidad hizo que cada parte fuera más fácil de probar y de entender. Me llevo una base práctica para construir sistemas web más seguros.

---

<p align="center">
  <strong>Elaborado por:</strong> Vasti Legaspi<br>
  <strong>Profesora:</strong> Ing. Irina Fong<br>
  Asignatura: Desarrollo Web<br>
  Universidad Tecnológica de Panamá<br>
  II semestre de 2026
</p>
