<?php
/**
 * Página de estado de la API (pública, sin token).
 * Permite comprobar desde el navegador que la API está en línea y conectada
 * a la base de datos, y lista los endpoints disponibles. No expone datos.
 */
require_once __DIR__ . '/config/cors.php';
require_once __DIR__ . '/config/database.php';

$base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
      . '://' . $_SERVER['HTTP_HOST']
      . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

getConexion()->query('SELECT 1');

responder(true, 'API Agenda de Contactos en línea.', [
    'base_de_datos' => 'conectada',
    'fecha_servidor' => date('Y-m-d H:i:s'),
    'endpoints' => [
        'POST ' . $base . '/auth/registrar.php'          => 'Registrar usuario (multipart/form-data)',
        'POST ' . $base . '/auth/login.php'              => 'Iniciar sesión (JSON), devuelve token',
        'GET  ' . $base . '/auth/perfil.php'             => 'Perfil del usuario (requiere token)',
        'POST ' . $base . '/auth/editar.php'             => 'Editar perfil (requiere token)',
        'POST ' . $base . '/auth/logout.php'             => 'Cerrar sesión (requiere token)',
        'GET  ' . $base . '/contactos/listar.php'        => 'Listar contactos (requiere token)',
        'GET  ' . $base . '/contactos/detalle.php?id=ID' => 'Detalle de un contacto (requiere token)',
        'POST ' . $base . '/contactos/crear.php'         => 'Crear contacto (requiere token)',
        'POST ' . $base . '/contactos/actualizar.php'    => 'Actualizar contacto (requiere token)',
        'POST ' . $base . '/contactos/eliminar.php'      => 'Eliminar contacto (requiere token)',
    ],
]);
