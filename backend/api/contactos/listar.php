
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

// Validar el token del usuario.
$usuario = autenticarUsuario($conn);

try {
    // Obtener únicamente los contactos del usuario autenticado.
    $sql = "SELECT id, nombre, apellido, telefono, email,
                   direccion, notas, foto, fecha_creacion
            FROM contactos
            WHERE usuario_id = :usuario_id
            ORDER BY nombre ASC";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':usuario_id' => $usuario['id']
    ]);

    $contactos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Construir dinámicamente la URL pública de las fotografías.
    $protocolo = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https://' : 'http://';

    $apiBaseUrl = $protocolo . $_SERVER['HTTP_HOST']
        . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');

    foreach ($contactos as &$contacto) {

        // Sanitizar los campos de texto.
        $contacto['nombre'] = sanitizarSalida($contacto['nombre']);
        $contacto['apellido'] = sanitizarSalida($contacto['apellido']);
        $contacto['telefono'] = sanitizarSalida($contacto['telefono']);
        $contacto['email'] = sanitizarSalida($contacto['email']);
        $contacto['direccion'] = sanitizarSalida($contacto['direccion']);
        $contacto['notas'] = sanitizarSalida($contacto['notas']);

        // Construir la URL de la fotografía.
        $contacto['foto'] = $apiBaseUrl
            . '/uploads/contactos/'
            . rawurlencode($contacto['foto']);
    }

    unset($contacto);

    echo json_encode([
        "success" => true,
        "message" => "Contactos obtenidos correctamente.",
        "data" => $contactos
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "No se pudieron obtener los contactos."
    ]);
}
