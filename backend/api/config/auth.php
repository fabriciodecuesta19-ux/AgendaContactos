
<?php

require_once __DIR__ . '/database.php';

function autenticarUsuario($conn)
{
    $headers = getallheaders();

    $authorization = $headers['Authorization']
        ?? $headers['authorization']
        ?? '';

    if (!preg_match('/Bearer\s+(.+)/i', $authorization, $matches)) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Token de autenticación no proporcionado."
        ]);

        exit();
    }

    $token = trim($matches[1]);

    $sql = "SELECT id, nombre_de_usuario, foto
            FROM usuarios
            WHERE token = :token
            AND token_expiracion > NOW()
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':token', $token);
    $stmt->execute();

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Token inválido o sesión expirada."
        ]);

        exit();
    }

    return $usuario;
}
