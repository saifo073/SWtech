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

$id_sessao = mysqli_real_escape_string($conn, session_id());
$id_usuario = (int)$_SESSION['id_usuario'];

$sql = "SELECT c.quantidade, p.nome, p.preco
        FROM carrinho c
        INNER JOIN produtos p ON p.id = c.id_produto
        WHERE c.id_sessao = '$id_sessao'";

if (!$resultado) {
    error_log("Erro na consulta: " . mysqli_error($conn));
}

$resultado = mysqli_query($conn, $sql);

$itens = array();
$total = 0;

while ($item = mysqli_fetch_assoc($resultado)) {
    $itens[] = $item;
    $total = $total + ($item['preco'] * $item['quantidade']);
}

if (count($itens) == 0) {
    $_SESSION['erro_pedido'] = 'Seu carrinho está vazio.';
    header('Location: carrinho.php');
    exit();
}

$sql = "SELECT * FROM usuarios WHERE id = $id_usuario";
if (!$resultado) {
    error_log("Erro na consulta: " . mysqli_error($conn));
}
$resultado_usuario = mysqli_query($conn, $sql);
$usuario = mysqli_fetch_assoc($resultado_usuario);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Confirmar pedido - SWtech</title>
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
            <form method="POST" action="carrinho.php">
                <button>Carrinho</button>
            </form>
        </li>
    </ul>
</nav>

<main class="container">

    <div class="card-form" style="max-width:700px;margin:auto">

        <h2>Confirmar pedido</h2>

        <h3>Dados do cliente</h3>

        <p>
            <?php echo htmlspecialchars($usuario['nome']); ?><br>
            CPF: <?php echo htmlspecialchars($usuario['cpf']); ?><br>
            Endereço: <?php echo htmlspecialchars($usuario['endereco']); ?><br>
            Bairro: <?php echo htmlspecialchars($usuario['bairro']); ?><br>
            Cidade: <?php echo htmlspecialchars($usuario['cidade']); ?><br>
            Estado: <?php echo htmlspecialchars($usuario['estado']); ?><br>
            CEP: <?php echo htmlspecialchars($usuario['cep']); ?>
        </p>

        <h3>Itens da compra</h3>

        <?php foreach ($itens as $item) { ?>

            <p>
                <?php echo htmlspecialchars($item['nome']); ?>
                (Quantidade: <?php echo $item['quantidade']; ?>)
            </p>

        <?php } ?>

        <div class="total-box">
            Total: R$ <?php echo number_format($total, 2, ',', '.'); ?>
        </div>

        <p style="background:#fff3cd;padding:12px;border-radius:6px">
            ATENÇÃO: Este pagamento é uma simulação escolar.
            Nenhuma cobrança real será realizada.
        </p>

        <?php if (isset($_SESSION['erro_pedido'])) { ?>

            <p class="mensagem-erro">
                <?php
                echo $_SESSION['erro_pedido'];
                unset($_SESSION['erro_pedido']);
                ?>
            </p>

        <?php } ?>

        <form method="POST" action="banco.php">

            <div class="form-group">
                <label>Forma de pagamento simulada:</label>

                <select name="forma_pagamento" id="forma_pagamento"
                    onchange="mostrarParcelas()" required>

                    <option value="">Selecione</option>
                    <option value="Pix">Pix (simulado)</option>
                    <option value="Boleto">Boleto (simulado)</option>
                    <option value="Cartao de Credito">
                        Cartão de crédito (simulado)
                    </option>

                </select>
            </div>

            <div class="form-group" id="area_parcelas" style="display:none">

                <label>Parcelas:</label>

                <select name="parcelas">
                    <option value="1x">1x</option>
                    <option value="2x">2x</option>
                    <option value="3x">3x</option>
                    <option value="6x">6x</option>
                    <option value="12x">12x</option>
                </select>

            </div>

            <input type="hidden" name="B4" value="1">

            <button class="btn btn-success" style="width:100%">
                Confirmar pedido simulado
            </button>

        </form>

    </div>

</main>

<script>
function mostrarParcelas() {
    var forma = document.getElementById('forma_pagamento').value;

    if (forma == 'Cartao de Credito') {
        document.getElementById('area_parcelas').style.display = 'block';
    } else {
        document.getElementById('area_parcelas').style.display = 'none';
    }
}
</script>

</body>
</html>
