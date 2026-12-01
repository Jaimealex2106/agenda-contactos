<?php
/**
 * GET /api/auth/perfil.php   (Header Authorization: Bearer TOKEN)
 * Devuelve los datos del usuario autenticado.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('GET');
$usuarioId = validarToken();

$stmt = getConexion()->prepare('SELECT id, nombre_de_usuario, foto, fecha_registro FROM usuarios WHERE id = ?');
$stmt->execute([$usuarioId]);
$u = $stmt->fetch();

responder(true, '', [
    'data' => [
        'id'                => (int) $u['id'],
        'nombre_de_usuario' => $u['nombre_de_usuario'],
        'foto'              => $u['foto'] ?? '',
        'fecha_registro'    => $u['fecha_registro'],
    ],
]);
