<?php
/**
 * GET /api/contactos/listar.php   (Bearer TOKEN)
 * Lista únicamente los contactos del usuario autenticado (filtrado por usuario_id).
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('GET');
$usuarioId = validarToken();

$stmt = getConexion()->prepare(
    'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
       FROM contactos
      WHERE usuario_id = ?
      ORDER BY nombre, apellido'
);
$stmt->execute([$usuarioId]);

responder(true, '', ['data' => array_map('formatearContacto', $stmt->fetchAll())]);
