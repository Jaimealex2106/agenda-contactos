<?php
/**
 * POST /api/contactos/actualizar.php   (multipart/form-data + Bearer TOKEN)
 * Obligatorios: id, nombre, telefono. Opcionales: foto, apellido, email, direccion, notas.
 * Si no se envía una foto nueva, se conserva la anterior.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');
$usuarioId = validarToken();
$id        = exigirId($_POST['id'] ?? null);
$d         = datosContacto();

$pdo  = getConexion();
$stmt = $pdo->prepare('SELECT foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
$stmt->execute([$id, $usuarioId]);
$actual = $stmt->fetch();

if (!$actual) {
    responder(false, 'Contacto no encontrado o no pertenece a tu cuenta.', [], 404);
}

$d['foto'] = $actual['foto'];
if (hayArchivo('foto')) {
    $d['foto'] = subirImagen('foto', 'contactos');
    borrarImagen($actual['foto']);
}

$stmt = $pdo->prepare(
    'UPDATE contactos
        SET nombre = ?, apellido = ?, telefono = ?, email = ?, direccion = ?, notas = ?, foto = ?
      WHERE id = ? AND usuario_id = ?'
);
$stmt->execute([
    $d['nombre'], $d['apellido'], $d['telefono'], $d['email'],
    $d['direccion'], $d['notas'], $d['foto'], $id, $usuarioId,
]);

$d['id'] = $id;
responder(true, 'Contacto actualizado correctamente', ['data' => formatearContacto($d)]);
