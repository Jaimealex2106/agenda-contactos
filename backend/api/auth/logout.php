<?php
/**
 * POST /api/auth/logout.php   (Bearer TOKEN)
 * Invalida el token del usuario en la base de datos.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');
$usuarioId = validarToken();

$stmt = getConexion()->prepare('UPDATE usuarios SET token = NULL, token_expiracion = NULL WHERE id = ?');
$stmt->execute([$usuarioId]);

responder(true, 'Sesión cerrada correctamente');
