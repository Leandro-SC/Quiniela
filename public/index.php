<?php
/*
|--------------------------------------------------------------------------
| Front Controller - Punto de entrada HTTP
|--------------------------------------------------------------------------
| Este archivo recibe todas las peticiones web y delega al router.
| Aquí se configura el entorno, la sesión y el autoloader básico.
*/

declare(strict_types=1);

/**
 * Configuración de errores según entorno.
 * APP_ENV se leerá más adelante desde config/app.php, pero aquí
 * aseguramos que en ausencia del archivo se muestre algo útil.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

/*
|--------------------------------------------------------------------------
| Definir rutas base
|--------------------------------------------------------------------------
*/
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('STORAGE_PATH', BASE_PATH . '/storage');

/*
|--------------------------------------------------------------------------
| Cargar configuración de la aplicación
|--------------------------------------------------------------------------
| Se carga config/app.php, que a su vez lee variables de entorno.
| Si el archivo no existe, se detiene la ejecución con un mensaje claro.
*/
$configFile = CONFIG_PATH . '/app.php';
if (!file_exists($configFile)) {
    http_response_code(500);
    echo 'Configuración no encontrada. Asegúrese de haber creado config/app.php y .env.';
    exit;
}

$config = require $configFile;

/*
|--------------------------------------------------------------------------
| Ajustar reporte de errores según APP_DEBUG
|--------------------------------------------------------------------------
*/
if (!empty($config['app']['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}

/*
|--------------------------------------------------------------------------
| Configuración y endurecimiento de sesión
|--------------------------------------------------------------------------
| - session.cookie_httponly: evita acceso JavaScript a la cookie.
| - session.cookie_secure: obliga a HTTPS cuando está disponible.
| - session.use_strict_mode: evita reutilización de IDs de sesión.
| - session.use_only_cookies: prohíbe propagación por URL.
| - session.cookie_samesite: ayuda a mitigar CSRF (Lax/Strict).
*/
$secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

session_name($config['session']['name'] ?? 'quiniela_sess');

session_set_cookie_params([
    'lifetime' => $config['session']['lifetime'] ?? 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => $secureCookie,
    'httponly' => true,
    'samesite' => $config['session']['samesite'] ?? 'Lax',
]);

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| Autoloader simple para clases bajo el namespace App\
|--------------------------------------------------------------------------
| Permite cargar clases como App\Controllers\HomeController desde /app.
| En pasos posteriores, si se usa Composer como autoloader principal,
| este bloque puede convivir o delegarse a vendor/autoload.php.
*/
spl_autoload_register(function (string $class): void {
    // Solo manejar clases que comiencen con el namespace App\
    $prefix = 'App\\';
    $baseDir = APP_PATH . '/';

    $len = strlen($prefix);
    if (strncmp($class, $prefix, $len) !== 0) {
        return;
    }

    // Reemplazar namespace por ruta de carpeta
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

/*
|--------------------------------------------------------------------------
| Cargar autoloader de Composer si existe (Guzzle, Dompdf, PHPMailer, etc.)
|--------------------------------------------------------------------------
*/
$composerAutoload = BASE_PATH . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require $composerAutoload;
}

/*
|--------------------------------------------------------------------------
| Crear instancia de Router y despachar la petición
|--------------------------------------------------------------------------
| El archivo app/Router.php se definirá en el Paso 5, con:
|   - Registro de rutas.
|   - Aplicación de middlewares (Geo, Auth, CSRF, RateLimit).
*/
use App\Router;

$routerFile = APP_PATH . '/Router.php';
if (!file_exists($routerFile)) {
    // Manejo simple mientras se completa el Paso 5
    http_response_code(503);
    echo 'El router de la aplicación aún no está disponible. Espere a que se complete el Paso 5.';
    exit;
}

require $routerFile;

// Obtener la URI y el método de la petición actual
$requestUri    = $_SERVER['REQUEST_URI'] ?? '/';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Normalizar la URI (quitar query string)
if (false !== $pos = strpos($requestUri, '?')) {
    $requestUri = substr($requestUri, 0, $pos);
}

// Instanciar y despachar
$router = new Router($config);
$router->dispatch($requestMethod, $requestUri);
