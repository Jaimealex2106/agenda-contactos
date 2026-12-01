<?php
/**
 * GET /api/contactos/detalle.php?id=1   (Bearer TOKEN)
 * Devuelve un contacto solo si pertenece al usuario autenticado.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('GET');
$usuarioId = validarToken();
$id        = exigirId($_GET['id'] ?? null);

$stmt = getConexion()->prepare(
    'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
       FROM contactos
      WHERE id = ? AND usuario_id = ?
      LIMIT 1'
);
$stmt->execute([$id, $usuarioId]);
$contacto = $stmt->fetch();

if (!$contacto) {
    responder(false, 'Contacto no encontrado o no pertenece a tu cuenta.', [], 404);
}

responder(true, '', ['data' => formatearContacto($contacto)]);
