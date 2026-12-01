<?php
/**
 * POST /api/auth/login.php   (application/json)
 * Entrada: { "nombre_de_usuario": "...", "password": "..." }
 * Verifica credenciales con password_verify, genera un token con expiración
 * y lo guarda en la tabla usuarios.
 */
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

exigirMetodo('POST');

$datos    = leerJson();
$usuario  = limpiar($datos['nombre_de_usuario'] ?? '');
$password = (string) ($datos['password'] ?? '');

if ($usuario === '' || $password === '') {
    responder(false, 'El nombre de usuario y la contraseña son obligatorios.', [], 400);
}

$pdo  = getConexion();
$stmt = $pdo->prepare('SELECT id, nombre_de_usuario, password, foto FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1');
$stmt->execute([$usuario]);
$fila = $stmt->fetch();

if (!$fila || !password_verify($password, $fila['password'])) {
    responder(false, 'Usuario o clave incorrectos.', [], 401);
}

[$token, $expiracion] = generarToken();

$stmt = $pdo->prepare('UPDATE usuarios SET token = ?, token_expiracion = ? WHERE id = ?');
$stmt->execute([$token, $expiracion, $fila['id']]);

responder(true, 'Inicio de sesión exitoso', [
    'token'   => $token,
    'usuario' => [
        'id'                => (int) $fila['id'],
        'nombre_de_usuario' => $fila['nombre_de_usuario'],
        'foto'              => $fila['foto'] ?? '',
    ],
]);
