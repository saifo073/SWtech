
<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

session_start();

if (!isset($_SESSION['Logado']) || $_SESSION['Logado'] != 'ok') {
    header('Location: login.php');
    exit();
}

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    require_once 'app/cons.php';

    $conn = mysqli_connect($server, $user, $password, $db);

    if (!$conn) {
        die('Erro ao conectar ao banco de dados.');
    }

    mysqli_set_charset($conn, "utf8mb4");

    $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
    $preco = isset($_POST['preco']) ? number_format((float)$_POST['preco'], 2, '.', '') : 0;
    $categoria = isset($_POST['categoria']) ? trim($_POST['categoria']) : '';
    $descricao = isset($_POST['descricao']) ? trim($_POST['descricao']) : '';

    if ($nome == '' || $preco <= 0 || $categoria == '' || $descricao == '') {

        $mensagem = 'Preencha todos os campos corretamente.';

    } elseif (!isset($_FILES['imagem'])) {

        $mensagem = 'Selecione uma imagem.';

    } elseif ($_FILES['imagem']['error'] != 0) {

        $mensagem = 'Erro ao enviar a imagem.';

    } elseif ($_FILES['imagem']['size'] > 3 * 1024 * 1024) {

        $mensagem = 'A imagem deve ter no máximo 3 MB.';

    } else {

        $tipo = mime_content_type($_FILES['imagem']['tmp_name']);

        if ($tipo == 'image/jpeg') {
            $extensao = 'jpg';
        } elseif ($tipo == 'image/png') {
            $extensao = 'png';
        } elseif ($tipo == 'image/webp') {
            $extensao = 'webp';
        } else {
            $extensao = '';
        }

        if ($extensao == '') {

            $mensagem = 'Envie uma imagem JPG, PNG ou WEBP.';

        } else {

            $pasta = 'img/produtos/';

            if (!is_dir($pasta)) {
                mkdir($pasta, 0755, true);
            }

            $arquivo = uniqid() . '.' . $extensao;
            $destino = $pasta . $arquivo;

            if (move_uploaded_file($_FILES['imagem']['tmp_name'], $destino)) {

                $nome = mysqli_real_escape_string($conn, $nome);
                $categoria = mysqli_real_escape_string($conn, $categoria);
                $descricao = mysqli_real_escape_string($conn, $descricao);
                $destino = mysqli_real_escape_string($conn, $destino);

                $sql = "INSERT INTO produtos
                (nome, preco, categoria, imagem, descricao)
                VALUES
                ('$nome', $preco, '$categoria', '$destino', '$descricao')";

                if (mysqli_query($conn, $sql)) {

                    $mensagem = 'Produto cadastrado com sucesso!';

                } else {

                    unlink('img/produtos/' . $arquivo);
                    $mensagem = 'Erro ao salvar o produto no banco de dados.';
                }

            } else {

                $mensagem = 'Não foi possível salvar a imagem.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastrar produto - SWtech</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="wrapper-center">

    <div class="card-form">

        <h2>Cadastrar produto</h2>

        <?php if ($mensagem != '') { ?>

            <p style="text-align:center;margin-bottom:15px">
                <?php echo htmlspecialchars($mensagem); ?>
            </p>

        <?php } ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Nome</label>
                <input type="text" name="nome" required>
            </div>

            <div class="form-group">
                <label>Preço</label>
                <input type="number" name="preco"
                       min="0.01" step="0.01" required>
            </div>

            <div class="form-group">
                <label>Categoria</label>
                <input type="text" name="categoria" required
                       placeholder="notebooks, celulares ou acessorios">
            </div>

            <div class="form-group">
                <label>Descrição</label>
                <input type="text" name="descricao" required>
            </div>

            <div class="form-group">
                <label>Imagem do produto</label>
                <input type="file" name="imagem"
                       accept="image/jpeg,image/png,image/webp" required>
            </div>

            <button class="btn btn-primary" type="submit"
                    style="width:100%">
                Salvar produto
            </button>

        </form>

        <form method="POST" action="index.php" style="margin-top:10px">
            <button class="btn btn-primary" style="width:100%">
                Voltar à página inicial
            </button>
        </form>

    </div>

</div>

</body>
</html>
