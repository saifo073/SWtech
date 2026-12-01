
<?php
session_start();

require_once 'app/cons.php';

$conn = mysqli_connect($server, $user, $password, $db);

if (!$conn) {
    error_log("Erro na conexão: " . mysqli_connect_error());
    http_response_code(500);
    exit("Não foi possível conectar ao sistema. Tente novamente mais tarde.");
}

mysqli_set_charset($conn, "utf8mb4");

$token = isset($_GET['token']) ? $_GET['token'] : '';

$mensagem = 'Link inválido ou expirado.';

if ($token != '') {

    $token = mysqli_real_escape_string($conn, $token);

    $sql = "SELECT id FROM usuarios
            WHERE token_verificacao = '$token'
            AND email_verificado = 0";

    $resultado = mysqli_query($conn, $sql);

    if ($resultado && mysqli_num_rows($resultado) > 0) {

        $usuario = mysqli_fetch_assoc($resultado);
        $id_usuario = (int)$usuario['id'];

        $sql = "UPDATE usuarios
                SET email_verificado = 1,
                    token_verificacao = NULL
                WHERE id = $id_usuario";

        if (mysqli_query($conn, $sql)) {
            $mensagem = 'E-mail confirmado com sucesso!';
        } else {
            $mensagem = 'Não foi possível confirmar o e-mail.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Verificação de e-mail - SWtech</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="wrapper-center">

    <div class="card-form" style="text-align:center">

        <h2><?php echo htmlspecialchars($mensagem); ?></h2>

        <form method="POST" action="login.php">
            <button class="btn btn-primary" type="submit">
                Ir para o login
            </button>
        </form>

    </div>

</div>

</body>
</html>
