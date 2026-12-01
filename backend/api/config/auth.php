<?php
/**
 * Validación del token propietario.
 * Se incluye en cada endpoint protegido. Extrae el header
 * "Authorization: Bearer TOKEN", verifica que el token exista en la tabla
 * usuarios y que no haya expirado. Devuelve el id del usuario autenticado.
 */

require_once __DIR__ . '/database.php';

const HORAS_VIGENCIA_TOKEN = 8;

/** Obtiene el valor del header Authorization (compatible con Apache, Nginx y CGI). */
function obtenerHeaderAuthorization(): string
{
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return $_SERVER['HTTP_AUTHORIZATION'];
    }
    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $nombre => $valor) {
            if (strtolower($nombre) === 'authorization') {
                return $valor;
            }
        }
    }
    return '';
}

/** Extrae el token del header "Bearer TOKEN". */
function obtenerToken(): ?string
{
    $header = obtenerHeaderAuthorization();
    if (preg_match('/Bearer\s+([A-Fa-f0-9]{64})/', $header, $m)) {
        return $m[1];
    }
    return null;
}

/**
 * Valida el token y devuelve el usuario_id.
 * Si no hay token o es inválido/expirado responde success:false (401).
 */
function validarToken(): int
{
    $token = obtenerToken();
    if ($token === null) {
        responder(false, 'Acceso denegado. Token no proporcionado.', [], 401);
    }

    $pdo  = getConexion();
    $stmt = $pdo->prepare(
        'SELECT id FROM usuarios WHERE token = ? AND token_expiracion > ? LIMIT 1'
    );
    $stmt->execute([$token, date('Y-m-d H:i:s')]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        responder(false, 'Token inválido o expirado. Inicia sesión nuevamente.', [], 401);
    }

    return (int) $usuario['id'];
}

/** Genera un token aleatorio de 64 caracteres y su fecha de expiración. */
function generarToken(): array
{
    return [
        bin2hex(random_bytes(32)),
        date('Y-m-d H:i:s', time() + HORAS_VIGENCIA_TOKEN * 3600),
    ];
}
