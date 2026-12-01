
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

$cat = isset($_POST['cat']) ? $_POST['cat'] : 'todos';

if ($cat == 'todos') {
    $sql = "SELECT * FROM produtos ORDER BY id DESC";
} else {
    $cat = mysqli_real_escape_string($conn, $cat);
    $sql = "SELECT * FROM produtos
            WHERE categoria = '$cat'
            ORDER BY id DESC";
}

$resultado = mysqli_query($conn, $sql);

if (!$resultado) {
    error_log("Erro ao carregar produtos: " . mysqli_error($conn));
    $resultado = false;
}

$id_sessao = mysqli_real_escape_string($conn, session_id());

$sql_carrinho = "SELECT SUM(quantidade) AS total
                 FROM carrinho
                 WHERE id_sessao = '$id_sessao'";

$resultado_carrinho = mysqli_query($conn, $sql_carrinho);

if ($resultado_carrinho) {
    $qtd = mysqli_fetch_assoc($resultado_carrinho);
    $quantidade_carrinho = $qtd['total'];
} else {
    $quantidade_carrinho = 0;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>SWtech - Tecnologia</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<nav class="navbar">
    <div class="logo">SWtech</div>

    <ul>
        <li>
            <form method="POST" action="index.php">
                <input type="hidden" name="cat" value="todos">
                <button>Início</button>
            </form>
        </li>

        <li>
            <form method="POST" action="index.php">
                <input type="hidden" name="cat" value="notebooks">
                <button>Notebooks</button>
            </form>
        </li>

        <li>
            <form method="POST" action="index.php">
                <input type="hidden" name="cat" value="celulares">
                <button>Celulares</button>
            </form>
        </li>

        <li>
            <form method="POST" action="index.php">
                <input type="hidden" name="cat" value="acessorios">
                <button>Acessórios</button>
            </form>
        </li>

        <li>
            <form method="POST" action="login.php">
                <button>Login</button>
            </form>
        </li>

        <li>
            <form method="POST" action="carrinho.php">
                <button>
                    🛒 Carrinho (<?php echo (int)$quantidade_carrinho; ?>)
                </button>
            </form>
        </li>

        <?php if (isset($_SESSION['Logado']) && $_SESSION['Logado'] == 'ok') { ?>

            <li>
                <form method="POST" action="historico.php">
                    <button>Meus pedidos</button>
                </form>
            </li>

            <li>
                <form method="POST" action="cadastro_produto.php">
                    <button>Cadastrar produto</button>
                </form>
            </li>

            <li>
                <form method="POST" action="logout.php">
                    <button>Sair</button>
                </form>
            </li>

        <?php } ?>
    </ul>
</nav>

<div class="banner-container">
    <img src="img/Banner.png"
         style="width:100%;height:100%;object-fit:cover"
         alt="Banner SWtech">
</div>

<main class="container">

    <h1 class="section-title">Explore nossa tecnologia</h1>

    <p style="text-align:center;margin-bottom:25px;color:#718096">
        Encontre os produtos ideais para o seu dia a dia.
    </p>

    <div class="grid-produtos">

        <?php while ($produto = mysqli_fetch_assoc($resultado)) { ?>

            <form method="POST" action="detalhes.php" style="margin:0">

                <input type="hidden" name="id"
                       value="<?php echo (int)$produto['id']; ?>">

                <button type="submit" class="product-card"
                        style="width:100%;border:1px solid #e2e8f0">

                    <img src="<?php echo htmlspecialchars($produto['imagem']); ?>"
                         alt="<?php echo htmlspecialchars($produto['nome']); ?>">

                    <h3>
                        <?php echo htmlspecialchars($produto['nome']); ?>
                    </h3>

                    <p class="desc">
                        <?php echo htmlspecialchars($produto['descricao']); ?>
                    </p>

                    <div class="price">
                        R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?>
                    </div>

                    <span class="btn btn-primary">Ver detalhes</span>

                </button>

            </form>

        <?php } ?>

    </div>

</main>

</body>
</html>
