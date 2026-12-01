<?php
session_start();

if (!isset($_SESSION['Logado']) || $_SESSION['Logado'] != 'ok') {
    header('Location: login.php');
    exit();
}

require_once 'app/cons.php';

$conn = mysqli_connect($server, $user, $password, $db);

if (!$conn) {
    die("Erro ao conectar ao banco de dados.");
}

mysqli_set_charset($conn, "utf8mb4");

$id_usuario = (int)$_SESSION['id_usuario'];

$sql = "SELECT * FROM vendas
        WHERE id_usuario = $id_usuario
        ORDER BY data_hora DESC";

if (!$resultado) {
    error_log("Erro na consulta: " . mysqli_error($conn));
}

$resultado = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Histórico - SWtech</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<nav class="navbar">
    <div class="logo">SWtech</div>

    <ul>
        <li>
            <form method="POST" action="index.php">
                <button>Início</button>
            </form>
        </li>

        <li>
            <form method="POST" action="logout.php">
                <button>Sair</button>
            </form>
        </li>
    </ul>
</nav>

<main class="container">

    <h1 class="section-title">Histórico de pedidos</h1>

    <?php if (mysqli_num_rows($resultado) == 0) { ?>

        <p>Você ainda não realizou pedidos.</p>

    <?php } else { ?>

        <table class="carrinho-tabela">

            <tr>
                <th>Pedido</th>
                <th>Data</th>
                <th>Total</th>
                <th>Pagamento</th>
            </tr>

            <?php while ($pedido = mysqli_fetch_assoc($resultado)) { ?>

                <tr>
                    <td>
                        #<?php echo $pedido['numero_venda']; ?>
                    </td>

                    <td>
                        <?php echo $pedido['data_hora']; ?>
                    </td>

                    <td>
                        R$ <?php echo number_format($pedido['total_venda'], 2, ',', '.'); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($pedido['forma_pagamento']); ?>
                    </td>
                </tr>

            <?php } ?>

        </table>

    <?php } ?>

</main>

</body>
</html>
