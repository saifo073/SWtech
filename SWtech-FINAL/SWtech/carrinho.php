<?php
session_start();

require_once 'app/cons.php';

$conn = mysqli_connect($server, $user, $password, $db);

if (!$conn) {
    die("Erro ao conectar ao banco de dados.");
}

mysqli_set_charset($conn, "utf8mb4");

$id_sessao = session_id();

$sql = "SELECT c.id_produto, c.quantidade, p.nome, p.preco, p.imagem
        FROM carrinho c
        INNER JOIN produtos p ON p.id = c.id_produto
        WHERE c.id_sessao = '$id_sessao'";

$resultado = mysqli_query($conn, $sql);

$itens = array();
$total = 0;

while ($item = mysqli_fetch_assoc($resultado)) {
    $itens[] = $item;
    $total = $total + ($item['preco'] * $item['quantidade']);
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Carrinho - SWtech</title>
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
    </ul>
</nav>

<main class="container">

    <h1 class="section-title">Meu Carrinho</h1>

    <?php if (isset($_SESSION['erro_pedido'])) { ?>

        <p class="mensagem-erro">
            <?php
            echo $_SESSION['erro_pedido'];
            unset($_SESSION['erro_pedido']);
            ?>
        </p>

    <?php } ?>

    <?php if (count($itens) == 0) { ?>

        <div class="card-form" style="margin:auto;text-align:center">
            <h2>Seu carrinho está vazio.</h2>

            <form method="POST" action="index.php">
                <button class="btn btn-primary">
                    Voltar às compras
                </button>
            </form>
        </div>

    <?php } else { ?>

        <div class="carrinho-lista">

            <?php foreach ($itens as $item) { ?>

                <?php
                $subtotal = $item['preco'] * $item['quantidade'];
                ?>

                <div class="carrinho-item">

                    <img
                        class="carrinho-imagem"
                        src="<?php echo htmlspecialchars($item['imagem']); ?>"
                        alt="Produto"
                    >

                    <div class="carrinho-info">

                        <h3>
                            <?php echo htmlspecialchars($item['nome']); ?>
                        </h3>

                        <p>
                            R$ <?php echo number_format($item['preco'], 2, ',', '.'); ?>
                        </p>

                        <div class="controle-quantidade">

                            <form method="POST" action="banco.php">
                                <input type="hidden" name="id_produto"
                                    value="<?php echo $item['id_produto']; ?>">
                                <input type="hidden" name="acao_quantidade" value="menos">

                                <button class="botao-quantidade" type="submit">
                                    −
                                </button>
                            </form>

                            <span>
                                <?php echo $item['quantidade']; ?>
                            </span>

                            <form method="POST" action="banco.php">
                                <input type="hidden" name="id_produto"
                                    value="<?php echo $item['id_produto']; ?>">
                                <input type="hidden" name="acao_quantidade" value="mais">

                                <button class="botao-quantidade" type="submit">
                                    +
                                </button>
                            </form>

                        </div>

                        <p class="subtotal-item">
                            Subtotal:
                            R$ <?php echo number_format($subtotal, 2, ',', '.'); ?>
                        </p>

                    </div>

                    <form method="POST" action="banco.php">
                        <input type="hidden" name="id_produto"
                            value="<?php echo $item['id_produto']; ?>">
                        <input type="hidden" name="B7" value="1">

                        <button class="btn btn-danger btn-remover">
                            Remover
                        </button>
                    </form>

                </div>

            <?php } ?>

        </div>

        <div class="total-box">
            Total: R$ <?php echo number_format($total, 2, ',', '.'); ?>
        </div>

        <div class="botoes-carrinho">

            <form method="POST" action="index.php">
                <button class="btn btn-primary">
                    Continuar comprando
                </button>
            </form>

            <form method="POST" action="confirmar.php">
                <button class="btn btn-success">
                    Finalizar compra
                </button>
            </form>

        </div>

    <?php } ?>

</main>

</body>
</html>
