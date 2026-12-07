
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

$usuario = autenticarUsuario($conn);

// Obtener los datos del formulario.
$nombre = trim($_POST['nombre'] ?? '');
$apellido = trim($_POST['apellido'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$email = trim($_POST['email'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$notas = trim($_POST['notas'] ?? '');

// Validar campos obligatorios.
if ($nombre === '' || $telefono === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "El nombre y el teléfono son obligatorios."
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

// Comprobar que se recibió una fotografía.
if (
    !isset($_FILES['foto']) ||
    $_FILES['foto']['error'] !== UPLOAD_ERR_OK
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "La fotografía del contacto es obligatoria."
    ]);
    exit();
}

$foto = $_FILES['foto'];

// Validar tamaño.
if ($foto['size'] > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "La fotografía no debe superar los 5 MB."
    ]);
    exit();
}

// Validar que el archivo sea una imagen.
$informacionImagen = @getimagesize($foto['tmp_name']);

if ($informacionImagen === false) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "El archivo seleccionado no es una imagen válida."
    ]);
    exit();
}

// Validar formato permitido mediante MIME.
$mime = mime_content_type($foto['tmp_name']);

$tiposPermitidos = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

if (!isset($tiposPermitidos[$mime])) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Formato de imagen no permitido. Usa JPG, PNG o WEBP."
    ]);
    exit();
}

$directorio = __DIR__ . '/../uploads/contactos/';

// Crear directorio si no existe.
if (!is_dir($directorio)) {
    if (!mkdir($directorio, 0755, true)) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "No se pudo preparar el directorio de fotografías."
        ]);
        exit();
    }
}

// Generar nombre aleatorio.
$nombreFoto = bin2hex(random_bytes(16))
    . '.' . $tiposPermitidos[$mime];

$rutaFoto = $directorio . $nombreFoto;

// Mover fotografía al directorio definitivo.
if (!move_uploaded_file($foto['tmp_name'], $rutaFoto)) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "No se pudo guardar la fotografía."
    ]);
    exit();
}

try {

    // Insertar contacto asociado al usuario autenticado.
    $sql = "INSERT INTO contactos
            (usuario_id, nombre, apellido, telefono, email,
             direccion, notas, foto)
            VALUES
            (:usuario_id, :nombre, :apellido, :telefono, :email,
             :direccion, :notas, :foto)";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':usuario_id' => $usuario['id'],
        ':nombre' => $nombre,
        ':apellido' => $apellido,
        ':telefono' => $telefono,
        ':email' => $email !== '' ? $email : null,
        ':direccion' => $direccion !== '' ? $direccion : null,
        ':notas' => $notas !== '' ? $notas : null,
        ':foto' => $nombreFoto
    ]);

    // Construir URL pública de la fotografía.
    $protocolo = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https://' : 'http://';

    $apiBaseUrl = $protocolo . $_SERVER['HTTP_HOST']
        . dirname(dirname($_SERVER['SCRIPT_NAME']));

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Contacto creado correctamente.",
        "data" => [
            "id" => $conn->lastInsertId(),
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

    // Eliminar fotografía si ocurrió algún error.
    if (is_file($rutaFoto)) {
        unlink($rutaFoto);
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "No se pudo crear el contacto."
    ]);
}
