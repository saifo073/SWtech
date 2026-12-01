<?php
session_start();

require_once 'app/cons.php';
require_once 'app/enviar_verificacao.php';

$conn = mysqli_connect($server, $user, $password, $db);

if (!$conn) {
    error_log("Erro na conexão: " . mysqli_connect_error());
    http_response_code(500);
    exit("Não foi possível conectar ao sistema. Tente novamente mais tarde.");
}

mysqli_set_charset($conn, "utf8mb4");

$id_sessao = session_id();
$id_sessao = mysqli_real_escape_string($conn, $id_sessao);

/* B1 - CADASTRO */
if (isset($_POST['B1'])) {

    $nome = mysqli_real_escape_string($conn, $_POST['nome']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $cpf = mysqli_real_escape_string($conn, $_POST['cpf']);
    $endereco = mysqli_real_escape_string($conn, $_POST['endereco']);
    $bairro = mysqli_real_escape_string($conn, $_POST['bairro']);
    $cidade = mysqli_real_escape_string($conn, $_POST['cidade']);
    $estado = mysqli_real_escape_string($conn, $_POST['estado']);
    $cep = mysqli_real_escape_string($conn, $_POST['cep']);

    $sql = "INSERT INTO usuarios
    (nome, email, cpf, endereco, bairro, cidade, estado, cep)
    VALUES
    ('$nome', '$email', '$cpf', '$endereco',
    '$bairro', '$cidade', '$estado', '$cep')";

    if (mysqli_query($conn, $sql)) {

        $_SESSION['temp_id_usuario'] = mysqli_insert_id($conn);

        header('Location: cadastro2.php');
        exit();

    } else {

        $_SESSION['erro_cadastro'] = 'Não foi possível realizar o cadastro.';
        header('Location: cadastro1.php');
        exit();
    }
}

/* B2 - SEGUNDA ETAPA */
if (isset($_POST['B2'])) {

    if (!isset($_SESSION['temp_id_usuario'])) {
        header('Location: cadastro1.php');
        exit();
    }

    $login = mysqli_real_escape_string($conn, $_POST['login']);
    $senha = $_POST['senha'];
    $id_usuario = (int)$_SESSION['temp_id_usuario'];

    if ($login == '' || strlen($senha) < 6) {
        $_SESSION['erro_cadastro2'] = 'Confira o login e a senha.';
        header('Location: cadastro2.php');
        exit();
    }

    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    $sql = "INSERT INTO logins (login, senha, id_usuario)
            VALUES ('$login', '$senha_hash', $id_usuario)";

    if (mysqli_query($conn, $sql)) {

        $sql = "SELECT nome, email FROM usuarios WHERE id = $id_usuario";
        $resultado = mysqli_query($conn, $sql);
        $usuario = mysqli_fetch_assoc($resultado);

        $token = md5(uniqid());

        $sql = "UPDATE usuarios
                SET token_verificacao = '$token'
                WHERE id = $id_usuario";

        mysqli_query($conn, $sql);

        $enviado = enviarVerificacao(
            $usuario['email'],
            $usuario['nome'],
            $token
        );

        unset($_SESSION['temp_id_usuario']);

        if ($enviado) {
            $_SESSION['aviso_cadastro'] = 'Cadastro concluído! Confira seu e-mail.';
        } else {
            $_SESSION['aviso_cadastro'] = 'Cadastro concluído, mas não foi possível enviar o e-mail.';
        }

        header('Location: login.php');
        exit();

    } else {

        $_SESSION['erro_cadastro2'] = 'Não foi possível concluir o cadastro.';
        header('Location: cadastro2.php');
        exit();
    }
}

/* B3 - ENTRAR */
if (isset($_POST['B3'])) {
    $login = mysqli_real_escape_string($conn, $_POST['login']);
    $senha = $_POST['senha'];

    $sql = "SELECT * FROM logins WHERE login = '$login'";
    $resultado = mysqli_query($conn, $sql);

    if ($resultado && mysqli_num_rows($resultado) > 0) {
        $linha = mysqli_fetch_assoc($resultado);

        if (password_verify($senha, $linha['senha'])) {
            $_SESSION['Logado'] = 'ok';
            $_SESSION['Nome_Usuario'] = $login;
            $_SESSION['id_usuario'] = $linha['id_usuario'];

            header('Location: index.php');
            exit();
        }
    }

    $_SESSION['erro_login'] = true;
    header('Location: login.php');
    exit();
}
/* B4 - REGISTRAR PEDIDO SIMULADO */
if (isset($_POST['B4'])) {

    if (!isset($_SESSION['Logado']) || $_SESSION['Logado'] != 'ok') {
        header('Location: login.php');
        exit();
    }

    $id_usuario = (int)$_SESSION['id_usuario'];
    $usuario = mysqli_real_escape_string($conn, $_SESSION['Nome_Usuario']);

    $forma = mysqli_real_escape_string($conn, $_POST['forma_pagamento']);
    $parcelas = mysqli_real_escape_string($conn, $_POST['parcelas']);

    $sql = "SELECT c.id_produto, c.quantidade, p.nome, p.preco
            FROM carrinho c
            INNER JOIN produtos p ON p.id = c.id_produto
            WHERE c.id_sessao = '$id_sessao'";

    $resultado = mysqli_query($conn, $sql);

    $itens = array();
    $total = 0;
    $descricao = '';

    while ($item = mysqli_fetch_assoc($resultado)) {
        $itens[] = $item;
        $total = $total + ($item['preco'] * $item['quantidade']);

        $descricao = $descricao . $item['nome'] .
        ' (Quantidade: ' . $item['quantidade'] . ') ';
    }

    if (count($itens) == 0) {
        $_SESSION['erro_pedido'] = 'Seu carrinho está vazio.';
        header('Location: carrinho.php');
        exit();
    }

    if ($forma != 'Pix' && $forma != 'Boleto' && $forma != 'Cartao de Credito') {
        $_SESSION['erro_pedido'] = 'Selecione uma forma de pagamento.';
        header('Location: confirmar.php');
        exit();
    }

    if ($forma != 'Cartao de Credito') {
        $parcelas = '';
    }

    $numero = rand(100000, 999999);
    $data = date('Y-m-d H:i:s');

    mysqli_begin_transaction($conn);

    $sql = "INSERT INTO vendas
    (numero_venda, usuario, descricao_itens, data_hora,
    total_venda, forma_pagamento, parcelas, id_usuario)
    VALUES
    ($numero, '$usuario', '$descricao', '$data',
    $total, '$forma', '$parcelas', $id_usuario)";

    $resultado_venda = mysqli_query($conn, $sql);

    if ($resultado_venda) {

        $id_venda = mysqli_insert_id($conn);
        $erro = false;

        foreach ($itens as $item) {

            $id_produto = (int)$item['id_produto'];
            $quantidade = (int)$item['quantidade'];
            $preco = (float)$item['preco'];

            $sql_item = "INSERT INTO itens_venda
            (id_venda, id_produto, quantidade, preco_unitario)
            VALUES ($id_venda, $id_produto, $quantidade, $preco)";

            if (!mysqli_query($conn, $sql_item)) {
                $erro = true;
            }
        }

        $sql_limpar = "DELETE FROM carrinho
        WHERE id_sessao = '$id_sessao'";

        if (!mysqli_query($conn, $sql_limpar)) {
            $erro = true;
        }

        if (!$erro) {
            mysqli_commit($conn);

            $_SESSION['pedido'] = $numero;
            $_SESSION['pagamento_simulado'] = true;

            header('Location: sucesso.php');
            exit();
        }
    }

    mysqli_rollback($conn);

    $_SESSION['erro_pedido'] = 'Não foi possível registrar o pedido.';
    header('Location: confirmar.php');
    exit();
}

/* B5 - ATUALIZAR QUANTIDADE DO CARRINHO */
if (isset($_POST['acao_quantidade'])) {

    $id_produto = (int)$_POST['id_produto'];
    $acao = $_POST['acao_quantidade'];

    $sql = "SELECT quantidade FROM carrinho
            WHERE id_sessao = '$id_sessao'
            AND id_produto = $id_produto";

    $resultado = mysqli_query($conn, $sql);

    if ($resultado && mysqli_num_rows($resultado) > 0) {

        $item = mysqli_fetch_assoc($resultado);
        $quantidade = $item['quantidade'];

        if ($acao == 'mais' && $quantidade < 99) {
            $quantidade = $quantidade + 1;
        }

        if ($acao == 'menos' && $quantidade > 1) {
            $quantidade = $quantidade - 1;
        }

        $sql = "UPDATE carrinho
                SET quantidade = $quantidade
                WHERE id_sessao = '$id_sessao'
                AND id_produto = $id_produto";

        mysqli_query($conn, $sql);
    }

    header('Location: carrinho.php');
    exit();
}

/* B6 - ADICIONAR AO CARRINHO */
if (isset($_POST['B6'])) {

    $id_produto = (int)$_POST['id_produto'];

    $sql = "SELECT * FROM carrinho
            WHERE id_sessao = '$id_sessao'
            AND id_produto = $id_produto";

    $resultado = mysqli_query($conn, $sql);

    if (mysqli_num_rows($resultado) > 0) {

        $item = mysqli_fetch_assoc($resultado);
        $quantidade = $item['quantidade'] + 1;

        if ($quantidade <= 99) {
            $sql = "UPDATE carrinho
                    SET quantidade = $quantidade
                    WHERE id_sessao = '$id_sessao'
                    AND id_produto = $id_produto";

            mysqli_query($conn, $sql);
        }

    } else {

        $sql = "INSERT INTO carrinho
                (id_sessao, id_produto, quantidade)
                VALUES ('$id_sessao', $id_produto, 1)";

        mysqli_query($conn, $sql);
    }

    header('Location: carrinho.php');
    exit();
}

/* B7 - REMOVER PRODUTO */
if (isset($_POST['B7'])) {

    $id_produto = (int)$_POST['id_produto'];

    $sql = "DELETE FROM carrinho
            WHERE id_sessao = '$id_sessao'
            AND id_produto = $id_produto";

    mysqli_query($conn, $sql);

    header('Location: carrinho.php');
    exit();
}
