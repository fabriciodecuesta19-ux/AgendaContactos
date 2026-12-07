
<?php

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/sanitizar.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido."
    ]);
    exit();
}

$database = new Database();
$conn = $database->conectar();

if (!$conn) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error de conexión con la base de datos."
    ]);
    exit();
}

// Validar el token y obtener los datos del usuario.
$usuario = autenticarUsuario($conn);

// Construir la URL de la fotografía.
$fotoUrl = null;

if (!empty($usuario['foto'])) {

    $protocolo = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https://' : 'http://';

    $apiBaseUrl = $protocolo . $_SERVER['HTTP_HOST']
        . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');

    $fotoUrl = $apiBaseUrl
        . '/uploads/usuarios/'
        . rawurlencode($usuario['foto']);
}

// Devolver la información del perfil.
echo json_encode([
    "success" => true,
    "message" => "Perfil obtenido correctamente.",
    "data" => [
        "id" => $usuario['id'],
        "nombre_de_usuario" => sanitizarSalida($usuario['nombre_de_usuario']),
        "foto" => $fotoUrl
    ]
]);
