<?php
/**
 * Conexión a la base de datos con PDO.
 *
 * Edita las constantes con los datos de tu hosting (AlwaysData, etc.)
 * o crea el archivo config/credenciales.php (no se sube a GitHub) que
 * defina las mismas constantes; si existe, tiene prioridad.
 */

// Nunca mostrar errores internos (SQL, rutas, etc.) al cliente.
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('America/Mexico_City');

if (file_exists(__DIR__ . '/credenciales.php')) {
    require_once __DIR__ . '/credenciales.php';
}

defined('DB_HOST') || define('DB_HOST', 'mysql-TUCUENTA.alwaysdata.net');
defined('DB_NAME') || define('DB_NAME', 'TUCUENTA_agenda');
defined('DB_USER') || define('DB_USER', 'TUCUENTA');
defined('DB_PASS') || define('DB_PASS', 'TU_PASSWORD');

require_once __DIR__ . '/utils.php';

/**
 * Devuelve una única instancia de PDO configurada con:
 *  - errores como excepciones
 *  - sentencias preparadas reales (sin emulación)
 *  - resultados como arreglos asociativos
 */
function getConexion(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        // DB_DSN solo se usa para pruebas locales (por ejemplo SQLite).
        if (defined('DB_DSN')) {
            $pdo = new PDO(DB_DSN, null, null, $opciones);
        } else {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        }
    } catch (PDOException $e) {
        error_log('Error de conexión: ' . $e->getMessage());
        responder(false, 'No se pudo conectar con la base de datos.', [], 500);
    }

    return $pdo;
}
