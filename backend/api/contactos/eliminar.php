<?php
/**
 * POST /api/contactos/eliminar.php   (application/json + Bearer TOKEN)
 * Entrada: { "id": 1 }
 * Elimina el contacto solo si pertenece al usuario autenticado.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');
$usuarioId = validarToken();
$datos     = leerJson();
$id        = exigirId($datos['id'] ?? null);

$pdo  = getConexion();
$stmt = $pdo->prepare('SELECT foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
$stmt->execute([$id, $usuarioId]);
$contacto = $stmt->fetch();

if (!$contacto) {
    responder(false, 'Contacto no encontrado o no pertenece a tu cuenta.', [], 404);
}

$stmt = $pdo->prepare('DELETE FROM contactos WHERE id = ? AND usuario_id = ?');
$stmt->execute([$id, $usuarioId]);
borrarImagen($contacto['foto']);

responder(true, 'Contacto eliminado correctamente');
