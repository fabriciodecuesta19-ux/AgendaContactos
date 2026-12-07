
<?php

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sanitizar.php';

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

// Obtener y validar los datos JSON.
$datos = json_decode(file_get_contents("php://input"), true);

if (!is_array($datos)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Los datos enviados no tienen un formato válido."
    ]);
    exit();
}

$nombre = trim($datos['nombre_de_usuario'] ?? '');
$password = $datos['password'] ?? '';

if ($nombre === '' || $password === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Debes proporcionar usuario y contraseña."
    ]);
    exit();
}

if (mb_strlen($nombre, 'UTF-8') > 100) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "El nombre de usuario es demasiado largo."
    ]);
    exit();
}

try {

    // Buscar al usuario mediante una consulta preparada.
    $sql = "SELECT id, nombre_de_usuario, password, foto
            FROM usuarios
            WHERE nombre_de_usuario = :nombre
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':nombre' => $nombre
    ]);

    $usuario = $stmt->fetch();

    // Verificar las credenciales.
    if (!$usuario || !password_verify($password, $usuario['password'])) {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "Usuario o contraseña incorrectos."
        ]);
        exit();
    }

    // Generar un token aleatorio y seguro.
    $token = bin2hex(random_bytes(32));

    // Establecer una duración de 24 horas.
    $expiracion = date(
        'Y-m-d H:i:s',
        time() + (60 * 60 * 24)
    );

    // Guardar el token y su expiración en MySQL.
    $sql = "UPDATE usuarios
            SET token = :token,
                token_expiracion = :expiracion
            WHERE id = :id";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':token' => $token,
        ':expiracion' => $expiracion,
        ':id' => $usuario['id']
    ]);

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

    // Devolver los datos de autenticación.
    echo json_encode([
        "success" => true,
        "message" => "Inicio de sesión correcto.",
        "data" => [
            "id" => $usuario['id'],
            "nombre_de_usuario" => sanitizarSalida($usuario['nombre_de_usuario']),
            "foto" => $fotoUrl,
            "token" => $token,
            "token_expiracion" => $expiracion
        ]
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Error al iniciar sesión."
    ]);
}
