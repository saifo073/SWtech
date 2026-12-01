<?php

function banco($server, $user, $password, $db, $consulta){

    $conexao = mysqli_connect($server, $user, $password, $db);

    if(!$conexao){
        die("Erro ao conectar ao banco de dados.");
    }

    mysqli_set_charset($conexao, "utf8mb4");

    $resultado = mysqli_query($conexao, $consulta);

    if(!$resultado){
        die("Erro na consulta ao banco de dados.");
    }

    return $resultado;
}

?>
