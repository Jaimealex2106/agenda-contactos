<?php
/**
 * POST /api/auth/editar.php   (multipart/form-data + Bearer TOKEN)
 * Entrada: nombre_de_usuario, password (opcional), foto (opcional)
 * Actualiza los datos del usuario autenticado.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');
$usuarioId = validarToken();

$usuario  = limpiar($_POST['nombre_de_usuario'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($usuario === '') {
    responder(false, 'El nombre de usuario es obligatorio.', [], 400);
}
if (!validarUsuario($usuario)) {
    responder(false, 'El usuario debe tener de 3 a 50 caracteres (letras, números, punto o guion bajo).', [], 400);
}
if ($password !== '' && strlen($password) < 6) {
    responder(false, 'La nueva contraseña debe tener al menos 6 caracteres.', [], 400);
}

$pdo = getConexion();

// El nombre de usuario no debe pertenecer a otra cuenta.
$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? AND id <> ? LIMIT 1');
$stmt->execute([$usuario, $usuarioId]);
if ($stmt->fetch()) {
    responder(false, 'El nombre de usuario ya está en uso.', [], 409);
}

$stmt = $pdo->prepare('SELECT foto FROM usuarios WHERE id = ?');
$stmt->execute([$usuarioId]);
$fotoActual = $stmt->fetchColumn() ?: null;

$foto = $fotoActual;
if (hayArchivo('foto')) {
    $foto = subirImagen('foto', 'usuarios');
    borrarImagen($fotoActual);
}

if ($password !== '') {
    $stmt = $pdo->prepare('UPDATE usuarios SET nombre_de_usuario = ?, password = ?, foto = ? WHERE id = ?');
    $stmt->execute([$usuario, password_hash($password, PASSWORD_DEFAULT), $foto, $usuarioId]);
} else {
    $stmt = $pdo->prepare('UPDATE usuarios SET nombre_de_usuario = ?, foto = ? WHERE id = ?');
    $stmt->execute([$usuario, $foto, $usuarioId]);
}

responder(true, 'Perfil actualizado correctamente', [
    'usuario' => [
        'id'                => $usuarioId,
        'nombre_de_usuario' => $usuario,
        'foto'              => $foto ?? '',
    ],
]);
