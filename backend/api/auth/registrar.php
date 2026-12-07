
<?php

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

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
        "message" => "No se pudo conectar con la base de datos."
    ]);
    exit();
}

// Obtener los datos del formulario.
$nombre = trim($_POST['nombre_de_usuario'] ?? '');
$password = $_POST['password'] ?? '';

if ($nombre === '' || $password === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "El usuario y la contraseña son obligatorios."
    ]);
    exit();
}

// Validar longitud de los datos.
if (mb_strlen($nombre, 'UTF-8') > 100 || strlen($password) < 8) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "El usuario no debe superar 100 caracteres y la contraseña debe tener al menos 8."
    ]);
    exit();
}

try {

    // Comprobar si el usuario ya existe.
    $stmt = $conn->prepare(
        "SELECT id FROM usuarios WHERE nombre_de_usuario = :nombre"
    );

    $stmt->execute([
        ':nombre' => $nombre
    ]);

    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "El nombre de usuario ya está registrado."
        ]);
        exit();
    }

    $foto = null;
    $rutaFoto = null;

    // Procesar fotografía si fue proporcionada.
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException("Error al subir la fotografía.");
        }

        $permitidos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $mime = mime_content_type($_FILES['foto']['tmp_name']);

        if (!isset($permitidos[$mime])) {
            throw new RuntimeException("Formato de imagen no permitido.");
        }

        if ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException("La fotografía no debe superar 5 MB.");
        }

        $directorio = __DIR__ . '/../uploads/usuarios/';

        if (!is_dir($directorio)) {
            throw new RuntimeException("El directorio de fotografías no existe.");
        }

        $nombreArchivo = bin2hex(random_bytes(16))
            . '.' . $permitidos[$mime];

        $rutaFoto = $directorio . $nombreArchivo;

        if (!move_uploaded_file(
            $_FILES['foto']['tmp_name'],
            $rutaFoto
        )) {
            $rutaFoto = null;
            throw new RuntimeException("No se pudo guardar la fotografía.");
        }

        $foto = $nombreArchivo;
    }

    // Encriptar la contraseña.
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Registrar el usuario utilizando una consulta preparada.
    $sql = "INSERT INTO usuarios
            (nombre_de_usuario, password, foto)
            VALUES (:nombre, :password, :foto)";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':nombre' => $nombre,
        ':password' => $passwordHash,
        ':foto' => $foto
    ]);

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Usuario registrado correctamente."
    ]);

} catch (RuntimeException $e) {

    // Eliminar la fotografía si ocurrió un error.
    if ($rutaFoto !== null && is_file($rutaFoto)) {
        unlink($rutaFoto);
    }

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);

} catch (PDOException $e) {

    // Eliminar la fotografía si falló el registro en MySQL.
    if ($rutaFoto !== null && is_file($rutaFoto)) {
        unlink($rutaFoto);
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "No se pudo registrar el usuario."
    ]);
}
