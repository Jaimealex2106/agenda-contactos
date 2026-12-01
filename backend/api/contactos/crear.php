<?php
/**
 * POST /api/contactos/crear.php   (multipart/form-data + Bearer TOKEN)
 * Obligatorios: nombre, telefono, foto. Opcionales: apellido, email, direccion, notas.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');
$usuarioId = validarToken();
$d         = datosContacto();

if (!hayArchivo('foto')) {
    responder(false, 'La foto del contacto es obligatoria.', [], 400);
}
$d['foto'] = subirImagen('foto', 'contactos');

$pdo  = getConexion();
$stmt = $pdo->prepare(
    'INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $usuarioId, $d['nombre'], $d['apellido'], $d['telefono'],
    $d['email'], $d['direccion'], $d['notas'], $d['foto'],
]);

$d['id'] = $pdo->lastInsertId();

responder(true, 'Contacto creado correctamente', ['data' => formatearContacto($d)], 201);
