
<?php

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

// Leer y validar el JSON recibido.
$contenido = file_get_contents("php://input");
$datos = json_decode($contenido, true);

if (!is_array($datos)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Los datos enviados no tienen un formato JSON válido."
    ]);
    exit();
}

$id = filter_var(
    $datos['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Identificador de contacto inválido."
    ]);
    exit();
}

try {

    // Buscar el contacto perteneciente al usuario.
    $sql = "SELECT foto FROM contactos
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

    // Eliminar el registro de la base de datos.
    $sql = "DELETE FROM contactos
            WHERE id = :id
            AND usuario_id = :usuario_id";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':id' => $id,
        ':usuario_id' => $usuario['id']
    ]);

    if ($stmt->rowCount() !== 1) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "No se pudo confirmar la eliminación del contacto."
        ]);
        exit();
    }

    // Eliminar la fotografía asociada.
    $rutaFoto = __DIR__ . '/../uploads/contactos/'
        . basename($contacto['foto']);

    if (is_file($rutaFoto)) {
        if (!unlink($rutaFoto)) {
            error_log("No se pudo eliminar la fotografía del contacto: " . $id);
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Contacto eliminado correctamente."
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "No se pudo eliminar el contacto."
    ]);
}
