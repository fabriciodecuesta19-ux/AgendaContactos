
<?php

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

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

// Autenticar al usuario.
$usuario = autenticarUsuario($conn);

// Validar identificador.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Identificador de contacto inválido."
    ]);
    exit();
}

try {

    // Consultar únicamente contactos del usuario autenticado.
    $sql = "SELECT id, nombre, apellido, telefono, email,
                   direccion, notas, foto, fecha_creacion
            FROM contactos
            WHERE id = :id
            AND usuario_id = :usuario_id
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':id' => $id,
        ':usuario_id' => $usuario['id']
    ]);

    $contacto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contacto) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Contacto no encontrado."
        ]);
        exit();
    }

    // Construir la URL pública de la fotografía.
    $protocolo = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https://' : 'http://';

    $apiBaseUrl = $protocolo . $_SERVER['HTTP_HOST']
        . dirname(dirname($_SERVER['SCRIPT_NAME']));

    $contacto['foto'] = $apiBaseUrl
        . '/uploads/contactos/'
        . rawurlencode(basename($contacto['foto']));

    echo json_encode([
        "success" => true,
        "message" => "Contacto obtenido correctamente.",
        "data" => $contacto
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "No se pudo obtener el contacto."
    ]);
}
