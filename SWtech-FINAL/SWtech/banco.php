<?php
session_start();

require_once 'app/cons.php';

$conn = mysqli_connect($server, $user, $password, $db);

if (!$conn) {
    die("Erro ao conectar ao banco de dados.");
}

mysqli_set_charset($conn, "utf8mb4");

$id_sessao = session_id();
$id_sessao = mysqli_real_escape_string($conn, $id_sessao);

/* B1 - PRIMEIRA ETAPA DO CADASTRO */
if(isset($_POST['B1'])){
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $cpf = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = strtoupper(trim($_POST['estado'] ?? ''));
    $cep = trim($_POST['cep'] ?? '');

    if($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($cpf) !== 11 || $endereco === '' || $bairro === '' || $cidade === '' || strlen($estado) !== 2 || $cep === ''){
        $_SESSION['erro_cadastro'] = 'Confira os dados informados.';
        header('Location: cadastro1.php'); exit();
    }

    $stmt = $conn->prepare('INSERT INTO usuarios (nome, email, cpf, endereco, bairro, cidade, estado, cep) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssssssss', $nome, $email, $cpf, $endereco, $bairro, $cidade, $estado, $cep);
    if(!$stmt->execute()){
        $_SESSION['erro_cadastro'] = $stmt->errno == 1062 ? 'Este CPF ou e-mail já está cadastrado.' : 'Não foi possível salvar os dados.';
        header('Location: cadastro1.php'); exit();
    }
    $_SESSION['temp_id_usuario'] = $conn->insert_id;
    header('Location: cadastro2.php'); exit();
}

/* B2 - SEGUNDA ETAPA DO CADASTRO E ENVIO DO E-MAIL */
if(isset($_POST['B2'])){
    if(!isset($_SESSION['temp_id_usuario'])){ header('Location: cadastro1.php'); exit(); }
    $login = trim($_POST['login'] ?? '');
    $senha = $_POST['senha'] ?? '';
    if($login === '' || strlen($senha) < 6){
        $_SESSION['erro_cadastro2'] = 'Informe um login e uma senha com pelo menos 6 caracteres.';
        header('Location: cadastro2.php'); exit();
    }

    $id_usuario = (int)$_SESSION['temp_id_usuario'];
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO logins (login, senha, id_usuario) VALUES (?, ?, ?)');
    $stmt->bind_param('ssi', $login, $senha_hash, $id_usuario);
    if(!$stmt->execute()){
        $_SESSION['erro_cadastro2'] = $stmt->errno == 1062 ? 'Este login já está em uso.' : 'Não foi possível concluir o cadastro.';
        header('Location: cadastro2.php'); exit();
    }

    $stmt = $conn->prepare('SELECT nome, email FROM usuarios WHERE id = ?');
    $stmt->bind_param('i', $id_usuario);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();

    $token = bin2hex(random_bytes(32));
    $token_hash = hash('sha256', $token);
    $stmt = $conn->prepare('UPDATE usuarios SET token_verificacao = ? WHERE id = ?');
    $stmt->bind_param('si', $token_hash, $id_usuario);
    $stmt->execute();

    $enviado = enviarVerificacao($usuario['email'], $usuario['nome'], $token);
    unset($_SESSION['temp_id_usuario']);
    $_SESSION['aviso_cadastro'] = $enviado ? 'Cadastro concluído! Enviamos um link para confirmar seu e-mail.' : 'Cadastro concluído, mas não foi possível enviar o e-mail. Confira a configuração SMTP.';
    header('Location: login.php'); exit();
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

/* B6 - ADICIONAR PRODUTO AO CARRINHO */
if(isset($_POST['B6'])){
    $id_produto = (int)($_POST['id_produto'] ?? 0);
    $stmt = $conn->prepare('SELECT id FROM produtos WHERE id = ?');
    $stmt->bind_param('i', $id_produto);
    $stmt->execute();
    if($id_produto > 0 && $stmt->get_result()->num_rows === 1){
        $stmt = $conn->prepare('SELECT quantidade FROM carrinho WHERE id_sessao = ? AND id_produto = ?');
        $stmt->bind_param('si', $id_sessao, $id_produto);
        $stmt->execute();
        $atual = $stmt->get_result()->fetch_assoc();
        if($atual){
            $nova = min(99, (int)$atual['quantidade'] + 1);
            $stmt = $conn->prepare('UPDATE carrinho SET quantidade = ? WHERE id_sessao = ? AND id_produto = ?');
            $stmt->bind_param('isi', $nova, $id_sessao, $id_produto);
        }else{
            $stmt = $conn->prepare('INSERT INTO carrinho (id_sessao, id_produto, quantidade) VALUES (?, ?, 1)');
            $stmt->bind_param('si', $id_sessao, $id_produto);
        }
        $stmt->execute();
    }
    header('Location: carrinho.php'); exit();
}

/* B7 - REMOVER PRODUTO */
if(isset($_POST['B7'])){
    $id_produto = (int)($_POST['id_produto'] ?? 0);
    $stmt = $conn->prepare('DELETE FROM carrinho WHERE id_sessao = ? AND id_produto = ?');
    $stmt->bind_param('si', $id_sessao, $id_produto);
    $stmt->execute();
    header('Location: carrinho.php'); exit();
}

header('Location: index.php');
exit();
