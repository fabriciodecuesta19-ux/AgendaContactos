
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

// Validar el token del usuario.
$usuario = autenticarUsuario($conn);

// Obtener los datos del formulario.
$nombre = trim($_POST['nombre_de_usuario'] ?? '');
$password = $_POST['password'] ?? '';

// Validar los datos recibidos.
if ($nombre === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "El nombre de usuario es obligatorio."
    ]);
    exit();
}

if (
    mb_strlen($nombre, 'UTF-8') > 100 ||
    ($password !== '' && strlen($password) < 8)
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Nombre de usuario inválido o contraseña demasiado corta."
    ]);
    exit();
}

$rutaNuevaFoto = null;
$fotoAnterior = null;

try {

    // Comprobar que el nombre no pertenezca a otro usuario.
    $stmt = $conn->prepare(
        "SELECT id FROM usuarios
         WHERE nombre_de_usuario = :nombre
         AND id != :id"
    );

    $stmt->execute([
        ':nombre' => $nombre,
        ':id' => $usuario['id']
    ]);

    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "Ese nombre de usuario ya está ocupado."
        ]);
        exit();
    }

    $foto = null;

    // Procesar fotografía si se proporcionó una nueva.
    if (
        isset($_FILES['foto']) &&
        $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException(
                "Error al recibir la fotografía."
            );
        }

        $permitidos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $mime = mime_content_type($_FILES['foto']['tmp_name']);

        if (!isset($permitidos[$mime])) {
            throw new RuntimeException(
                "Formato de fotografía no permitido."
            );
        }

        if ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException(
                "La fotografía supera los 5 MB."
            );
        }

        $directorio = __DIR__ . '/../uploads/usuarios/';

        if (!is_dir($directorio)) {
            throw new RuntimeException(
                "El directorio de fotografías no existe."
            );
        }

        $nombreArchivo = bin2hex(random_bytes(16))
            . '.' . $permitidos[$mime];

        $rutaNuevaFoto = $directorio . $nombreArchivo;

        if (!move_uploaded_file(
            $_FILES['foto']['tmp_name'],
            $rutaNuevaFoto
        )) {
            $rutaNuevaFoto = null;

            throw new RuntimeException(
                "No se pudo guardar la fotografía."
            );
        }

        $foto = $nombreArchivo;
    }

    // Preparar la actualización del perfil.
    $sql = "UPDATE usuarios
            SET nombre_de_usuario = :nombre";

    $parametros = [
        ':nombre' => $nombre,
        ':id' => $usuario['id']
    ];

    // Actualizar contraseña solamente si se proporcionó una nueva.
    if ($password !== '') {
        $sql .= ", password = :password";

        $parametros[':password'] = password_hash(
            $password,
            PASSWORD_DEFAULT
        );
    }

    // Actualizar fotografía si se proporcionó una nueva.
    if ($foto !== null) {

        $stmtFoto = $conn->prepare(
            "SELECT foto FROM usuarios WHERE id = :id"
        );

        $stmtFoto->execute([
            ':id' => $usuario['id']
        ]);

        $fotoAnterior = $stmtFoto->fetchColumn();

        $sql .= ", foto = :foto";
        $parametros[':foto'] = $foto;
    }

    $sql .= " WHERE id = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute($parametros);

    // Eliminar la fotografía anterior después de actualizar.
    if ($foto !== null && !empty($fotoAnterior)) {

        $rutaAnterior = __DIR__ . '/../uploads/usuarios/'
            . basename($fotoAnterior);

        if (is_file($rutaAnterior)) {
            unlink($rutaAnterior);
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Perfil actualizado correctamente."
    ]);

} catch (RuntimeException $e) {

    // Eliminar fotografía nueva si ocurrió un error.
    if ($rutaNuevaFoto !== null && is_file($rutaNuevaFoto)) {
        unlink($rutaNuevaFoto);
    }

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);

} catch (PDOException $e) {

    // Eliminar fotografía nueva si falló la actualización.
    if ($rutaNuevaFoto !== null && is_file($rutaNuevaFoto)) {
        unlink($rutaNuevaFoto);
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "No se pudo actualizar el perfil."
    ]);
}
