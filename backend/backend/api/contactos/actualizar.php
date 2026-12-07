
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

// Obtener los datos.
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nombre = trim($_POST['nombre'] ?? '');
$apellido = trim($_POST['apellido'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$email = trim($_POST['email'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$notas = trim($_POST['notas'] ?? '');

// Validar campos obligatorios.
if (!$id || $id <= 0 || $nombre === '' || $telefono === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "El ID, nombre y teléfono son obligatorios."
    ]);
    exit();
}

// Validar longitudes.
if (
    mb_strlen($nombre, 'UTF-8') > 100 ||
    mb_strlen($apellido, 'UTF-8') > 100 ||
    mb_strlen($telefono, 'UTF-8') > 20 ||
    mb_strlen($email, 'UTF-8') > 150 ||
    mb_strlen($direccion, 'UTF-8') > 255
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Uno o más campos superan la longitud permitida."
    ]);
    exit();
}

// Validar correo electrónico.
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "El correo electrónico no es válido."
    ]);
    exit();
}

$rutaNuevaFoto = null;

try {

    // Buscar el contacto perteneciente al usuario autenticado.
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

    // Conservar la fotografía anterior por defecto.
    $nombreFoto = $contacto['foto'];
    $nuevaFoto = false;

    // Comprobar si se recibió una fotografía nueva.
    if (
        isset($_FILES['foto']) &&
        $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException(
                "Error al recibir la fotografía."
            );
        }

        $foto = $_FILES['foto'];

        if ($foto['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException(
                "La fotografía no debe superar los 5 MB."
            );
        }

        // Comprobar que sea una imagen real.
        $informacionImagen = @getimagesize($foto['tmp_name']);

        if ($informacionImagen === false) {
            throw new RuntimeException(
                "El archivo seleccionado no es una imagen válida."
            );
        }

        // Validar formato permitido.
        $mime = mime_content_type($foto['tmp_name']);

        $tiposPermitidos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($tiposPermitidos[$mime])) {
            throw new RuntimeException(
                "Formato de imagen no permitido. Usa JPG, PNG o WEBP."
            );
        }

        $directorio = __DIR__ . '/../uploads/contactos/';

        if (!is_dir($directorio)) {
            if (!mkdir($directorio, 0755, true)) {
                throw new RuntimeException(
                    "No se pudo preparar el directorio de fotografías."
                );
            }
        }

        // Generar un nombre aleatorio.
        $nombreFoto = bin2hex(random_bytes(16))
            . '.' . $tiposPermitidos[$mime];

        $rutaNuevaFoto = $directorio . $nombreFoto;

        if (!move_uploaded_file(
            $foto['tmp_name'],
            $rutaNuevaFoto
        )) {
            $rutaNuevaFoto = null;

            throw new RuntimeException(
                "No se pudo guardar la nueva fotografía."
            );
        }

        $nuevaFoto = true;
    }

    // Actualizar los datos mediante una consulta preparada.
    $sql = "UPDATE contactos SET
                nombre = :nombre,
                apellido = :apellido,
                telefono = :telefono,
                email = :email,
                direccion = :direccion,
                notas = :notas,
                foto = :foto
            WHERE id = :id
            AND usuario_id = :usuario_id";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':nombre' => $nombre,
        ':apellido' => $apellido,
        ':telefono' => $telefono,
        ':email' => $email !== '' ? $email : null,
        ':direccion' => $direccion !== '' ? $direccion : null,
        ':notas' => $notas !== '' ? $notas : null,
        ':foto' => $nombreFoto,
        ':id' => $id,
        ':usuario_id' => $usuario['id']
    ]);

    // Eliminar la fotografía anterior solamente si fue reemplazada.
    if ($nuevaFoto && !empty($contacto['foto'])) {

        $fotoAnterior = __DIR__ . '/../uploads/contactos/'
            . basename($contacto['foto']);

        if (is_file($fotoAnterior)) {
            unlink($fotoAnterior);
        }
    }

    // Construir URL pública.
    $protocolo = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https://' : 'http://';

    $apiBaseUrl = $protocolo . $_SERVER['HTTP_HOST']
        . dirname(dirname($_SERVER['SCRIPT_NAME']));

    echo json_encode([
        "success" => true,
        "message" => "Contacto actualizado correctamente.",
        "data" => [
            "id" => $id,
            "nombre" => $nombre,
            "apellido" => $apellido,
            "telefono" => $telefono,
            "email" => $email,
            "direccion" => $direccion,
            "notas" => $notas,
            "foto" => $apiBaseUrl . '/uploads/contactos/' . $nombreFoto
        ]
    ]);

} catch (Throwable $e) {

    // Limpiar la fotografía nueva si ocurrió algún error.
    if ($rutaNuevaFoto !== null && is_file($rutaNuevaFoto)) {
        unlink($rutaNuevaFoto);
    }

    error_log($e->getMessage());

    if ($e instanceof RuntimeException) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => $e->getMessage()
        ]);
    } else {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "No se pudo actualizar el contacto."
        ]);
    }
}
