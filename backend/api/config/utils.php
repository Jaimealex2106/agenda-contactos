<?php
/**
 * Funciones de apoyo compartidas por todos los endpoints:
 * respuestas JSON, lectura de datos, sanitización y subida de imágenes.
 */

const EXTENSIONES_PERMITIDAS = ['jpg', 'jpeg', 'png', 'webp'];
const MIMES_PERMITIDOS       = ['image/jpeg', 'image/png', 'image/webp'];
const TAMANO_MAXIMO          = 2 * 1024 * 1024; // 2 MB

// Cualquier excepción no controlada responde un JSON genérico (sin detalles internos).
set_exception_handler(function (Throwable $e) {
    error_log('Excepción no controlada: ' . $e->getMessage());
    responder(false, 'Ocurrió un error interno en el servidor.', [], 500);
});

/** Envía la respuesta JSON estándar y termina la ejecución. */
function responder(bool $success, string $message = '', array $extra = [], int $codigo = 200): void
{
    http_response_code($codigo);
    $respuesta = ['success' => $success];
    if ($message !== '') {
        $respuesta['message'] = $message;
    }
    echo json_encode(array_merge($respuesta, $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Restringe el método HTTP permitido para el endpoint. */
function exigirMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        responder(false, "Método no permitido. Usa $metodo.", [], 405);
    }
}

/** Lee el cuerpo JSON (application/json). Si no hay JSON, usa $_POST. */
function leerJson(): array
{
    $crudo = file_get_contents('php://input');
    $datos = json_decode($crudo ?: '', true);
    return is_array($datos) ? $datos : $_POST;
}

/** Sanitiza una entrada de texto: recorta, quita etiquetas HTML y escapa caracteres especiales. */
function limpiar($valor): string
{
    if (!is_scalar($valor)) {
        return '';
    }
    return htmlspecialchars(strip_tags(trim((string) $valor)), ENT_NOQUOTES, 'UTF-8');
}

/** Devuelve null cuando un campo opcional llega vacío. */
function opcional($valor): ?string
{
    $limpio = limpiar($valor);
    return $limpio === '' ? null : $limpio;
}

/** URL pública de la carpeta /api (ej. https://midominio.com/api). */
function urlBaseApi(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $esquema = $https ? 'https' : 'http';
    $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // SCRIPT_NAME = /api/contactos/crear.php  ->  /api
    $ruta = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
    return "$esquema://$host$ruta";
}

/** Validaciones de formato reutilizables (también se aplican en el Front-End). */
function validarTelefono(string $tel): bool
{
    return (bool) preg_match('/^[0-9+\-\s()]{7,20}$/', $tel);
}

function validarUsuario(string $usuario): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_.]{3,50}$/', $usuario);
}

/** Indica si se envió un archivo en el campo indicado. */
function hayArchivo(string $campo): bool
{
    return isset($_FILES[$campo]) && $_FILES[$campo]['error'] !== UPLOAD_ERR_NO_FILE;
}

/**
 * Valida y guarda una imagen enviada por multipart/form-data.
 * $carpeta: 'usuarios' o 'contactos'.
 * Devuelve la URL pública completa de la imagen guardada.
 */
function subirImagen(string $campo, string $carpeta): string
{
    $archivo = $_FILES[$campo];

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        responder(false, 'No se pudo recibir la imagen. Verifica que no exceda 2 MB.', [], 400);
    }
    if ($archivo['size'] > TAMANO_MAXIMO) {
        responder(false, 'La imagen no debe superar los 2 MB.', [], 400);
    }

    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $finfo     = new finfo(FILEINFO_MIME_TYPE);
    $mime      = $finfo->file($archivo['tmp_name']);

    if (!in_array($extension, EXTENSIONES_PERMITIDAS, true) || !in_array($mime, MIMES_PERMITIDOS, true)) {
        responder(false, 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.', [], 400);
    }

    $extension = $extension === 'jpeg' ? 'jpg' : $extension;
    $nombre    = $carpeta . '_' . bin2hex(random_bytes(12)) . '.' . $extension;
    $destino   = __DIR__ . "/../uploads/$carpeta/$nombre";

    if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
        error_log("No se pudo mover la imagen a $destino");
        responder(false, 'No se pudo guardar la imagen en el servidor.', [], 500);
    }

    return urlBaseApi() . "/uploads/$carpeta/$nombre";
}

/** Da formato estándar (contrato JSON) a un registro de contacto. */
function formatearContacto(array $c): array
{
    return [
        'id'        => (int) $c['id'],
        'nombre'    => $c['nombre'],
        'apellido'  => $c['apellido'] ?? '',
        'telefono'  => $c['telefono'],
        'email'     => $c['email'] ?? '',
        'direccion' => $c['direccion'] ?? '',
        'notas'     => $c['notas'] ?? '',
        'foto'      => $c['foto'] ?? '',
    ];
}

/** Valida los campos de un contacto recibidos por POST y devuelve los datos limpios. */
function datosContacto(): array
{
    $d = [
        'nombre'    => limpiar($_POST['nombre'] ?? ''),
        'apellido'  => opcional($_POST['apellido'] ?? ''),
        'telefono'  => limpiar($_POST['telefono'] ?? ''),
        'email'     => opcional($_POST['email'] ?? ''),
        'direccion' => opcional($_POST['direccion'] ?? ''),
        'notas'     => opcional($_POST['notas'] ?? ''),
    ];

    if ($d['nombre'] === '' || $d['telefono'] === '') {
        responder(false, 'El nombre y el teléfono son obligatorios.', [], 400);
    }
    if (mb_strlen($d['nombre']) > 100 || ($d['apellido'] !== null && mb_strlen($d['apellido']) > 100)) {
        responder(false, 'El nombre y el apellido no deben exceder 100 caracteres.', [], 400);
    }
    if (!validarTelefono($d['telefono'])) {
        responder(false, 'El teléfono debe tener entre 7 y 20 dígitos (se permiten +, -, espacios y paréntesis).', [], 400);
    }
    if ($d['email'] !== null && (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 120)) {
        responder(false, 'El correo electrónico no tiene un formato válido.', [], 400);
    }
    if ($d['direccion'] !== null && mb_strlen($d['direccion']) > 255) {
        responder(false, 'La dirección no debe exceder 255 caracteres.', [], 400);
    }

    return $d;
}

/** Obtiene un id entero positivo o responde error. */
function exigirId($valor): int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        responder(false, 'El id del contacto es obligatorio y debe ser numérico.', [], 400);
    }
    return $id;
}

/** Borra del disco una imagen previamente subida (a partir de su URL). */
function borrarImagen(?string $url): void
{
    if (!$url) {
        return;
    }
    if (preg_match('#/uploads/(usuarios|contactos)/([A-Za-z0-9_]+\.(jpg|png|webp))$#', $url, $m)) {
        $ruta = __DIR__ . "/../uploads/{$m[1]}/{$m[2]}";
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}
