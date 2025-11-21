<?php
/*
|--------------------------------------------------------------------------
| Configuración central de la aplicación
|--------------------------------------------------------------------------
| Este archivo lee variables de entorno y expone un arreglo de configuración
| accesible desde el resto del código (controladores, servicios, etc.).
|
| Nota importante:
| En cPanel no siempre está disponible "vlucas/phpdotenv", por eso aquí
| usamos un cargador sencillo de archivo .env si está presente. En caso
| de usar phpdotenv vía Composer, se puede reemplazar este bloque.
*/

declare(strict_types=1);

/**
 * Cargar un archivo .env simple si existe, asignando pares clave=valor
 * a las variables de entorno con putenv()/$_ENV/$_SERVER.
 *
 * Comentario en español:
 * Este cargador es básico y no soporta todas las características de
 * librerías avanzadas, pero es suficiente para un hosting compartido.
 */
$envFile = dirname(__DIR__) . '/.env';

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $name  = trim($parts[0]);
            $value = trim($parts[1], " \t\n\r\0\x0B\"'");
            if ($name !== '') {
                putenv("$name=$value");
                $_ENV[$name]    = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

/**
 * Función de ayuda para obtener variables de entorno con valor por defecto.
 */
if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }
        if ($value === 'true') {
            return true;
        }
        if ($value === 'false') {
            return false;
        }
        if (is_numeric($value)) {
            return $value + 0;
        }
        return $value;
    }
}

return [
    'app' => [
        'env'   => env('APP_ENV', 'local'),
        'debug' => env('APP_DEBUG', true),
        'url'   => env('APP_URL', 'http://localhost'),
        'key'   => env('APP_KEY', 'changeme_generar_valor_seguro'),
    ],

    'db' => [
        'host'      => env('DB_HOST', '127.0.0.1'),
        'port'      => env('DB_PORT', 3306),
        'database'  => env('DB_DATABASE', 'quiniela'),
        'username'  => env('DB_USERNAME', 'root'),
        'password'  => env('DB_PASSWORD', ''),
        'charset'   => env('DB_CHARSET', 'utf8mb4'),
        'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    ],

    'session' => [
        'name'      => env('SESSION_NAME', 'quiniela_sess'),
        'lifetime'  => env('SESSION_LIFETIME', 0),
        'samesite'  => env('SESSION_SAMESITE', 'Lax'),
    ],

    'geo' => [
        'primary_provider'   => env('GEO_PRIMARY_PROVIDER', 'ip-api'),
        'secondary_provider' => env('GEO_SECONDARY_PROVIDER', 'ipinfo'),
        'ipapi_endpoint'     => env('GEO_IPAPI_ENDPOINT', 'http://ip-api.com/json'),
        'ipinfo_endpoint'    => env('GEO_IPINFO_ENDPOINT', 'https://ipinfo.io'),
    ],

    'sports_api' => [
        'football_data' => [
            'api_key'   => env('FOOTBALL_DATA_API_KEY', ''),
            'base_url'  => env('FOOTBALL_DATA_BASE_URL', 'https://api.football-data.org/v4'),
        ],
        'api_football' => [
            'api_key'   => env('API_FOOTBALL_KEY', ''),
            'host'      => env('API_FOOTBALL_HOST', 'api-football-v1.p.rapidapi.com'),
            'base_url'  => env('API_FOOTBALL_BASE_URL', 'https://api-football-v1.p.rapidapi.com/v3'),
        ],
    ],

    'mail' => [
        'driver'        => env('MAIL_DRIVER', 'sendgrid'),
        'from_address'  => env('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
        'from_name'     => env('MAIL_FROM_NAME', 'Quiniela Automatizada'),

        'sendgrid' => [
            'api_key' => env('SENDGRID_API_KEY', ''),
        ],

        'mailgun' => [
            'api_key' => env('MAILGUN_API_KEY', ''),
            'domain'  => env('MAILGUN_DOMAIN', ''),
        ],

        'smtp' => [
            'host'       => env('SMTP_HOST', 'localhost'),
            'port'       => env('SMTP_PORT', 587),
            'username'   => env('SMTP_USERNAME', ''),
            'password'   => env('SMTP_PASSWORD', ''),
            'encryption' => env('SMTP_ENCRYPTION', 'tls'),
        ],
    ],

    'security' => [
        // Duración del token CSRF en segundos
        'csrf_ttl'           => env('CSRF_TOKEN_TTL', 7200),
        // Límite de peticiones por ventana de tiempo
        'rate_limit_max'     => env('RATE_LIMIT_MAX_REQUESTS', 100),
        'rate_limit_window'  => env('RATE_LIMIT_WINDOW', 60),
        // Políticas CSP básicas (se reforzarán en Paso 14)
        'csp_default_src'    => "'self'",
        'csp_script_src'     => "'self' 'unsafe-inline'",
        'csp_style_src'      => "'self' 'unsafe-inline'",
    ],

    'logging' => [
        'channel' => env('LOG_CHANNEL', 'single'),
        'level'   => env('LOG_LEVEL', 'info'),
        'path'    => STORAGE_PATH . '/logs/app.log',
    ],

    'paths' => [
        'base'     => BASE_PATH,
        'app'      => APP_PATH,
        'public'   => BASE_PATH . '/public',
        'storage'  => STORAGE_PATH,
        'vouchers' => STORAGE_PATH . '/vouchers',
        'logs'     => STORAGE_PATH . '/logs',
    ],
];
