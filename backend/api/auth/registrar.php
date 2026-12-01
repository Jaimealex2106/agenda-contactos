<?php
/**
 * POST /api/auth/registrar.php   (multipart/form-data)
 * Entrada: nombre_de_usuario, password, foto (opcional)
 * Registra un nuevo usuario guardando la contraseña con password_hash().
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

exigirMetodo('POST');

$usuario  = limpiar($_POST['nombre_de_usuario'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($usuario === '' || $password === '') {
    responder(false, 'El nombre de usuario y la contraseña son obligatorios.', [], 400);
}
if (!validarUsuario($usuario)) {
    responder(false, 'El usuario debe tener de 3 a 50 caracteres (letras, números, punto o guion bajo).', [], 400);
}
if (strlen($password) < 6) {
    responder(false, 'La contraseña debe tener al menos 6 caracteres.', [], 400);
}

$pdo  = getConexion();
$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1');
$stmt->execute([$usuario]);
if ($stmt->fetch()) {
    responder(false, 'El nombre de usuario ya está registrado.', [], 409);
}

$foto = hayArchivo('foto') ? subirImagen('foto', 'usuarios') : null;

$stmt = $pdo->prepare('INSERT INTO usuarios (nombre_de_usuario, password, foto) VALUES (?, ?, ?)');
$stmt->execute([$usuario, password_hash($password, PASSWORD_DEFAULT), $foto]);

responder(true, 'Usuario registrado correctamente', [
    'usuario' => [
        'id'                => (int) $pdo->lastInsertId(),
        'nombre_de_usuario' => $usuario,
        'foto'              => $foto ?? '',
    ],
], 201);
