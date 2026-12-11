<?php
    // Salva a PSE do atleta logado para um treino (do dia ou de dias anteriores).
    // Se ele já respondeu aquele treino, a resposta é atualizada em vez de duplicada.
    session_start();

    if(!isset($_SESSION['ID'])){
        session_destroy();
        header("Location: ../index.php"); exit;
    }

    date_default_timezone_set('America/Sao_Paulo');
    $hoje = date('Y-m-d');

    include '../preparacao_fisica/prog_semanas.php';
    require_once '../db_con.php';
    require_once 'comum.php';

    $id_atleta = (int)$_SESSION['ID'];
    $id_treino = isset($_POST['id_treino']) ? (int)$_POST['id_treino'] : 0;

    // O treino precisa existir, ser da temporada atual e não ser no futuro
    $sql = "SELECT id, data FROM treinos WHERE id=".$id_treino." AND id>=".PSE_PRIMEIRO_TREINO." AND data<='".$hoje."'";
    $treino = mysqli_fetch_assoc(mysqli_query($con, $sql));
    if(!$treino){
        $_SESSION['ALERTA'] = "Treino inválido. Escolha um treino da lista.";
        header('Location: ./'); exit;
    }

    $ses = isset($_POST['ses']) ? (int)$_POST['ses'] : -1;
    $descs = (isset($_POST['descs']) && $_POST['descs'] !== '') ? (int)$_POST['descs'] : 0;
    if($ses < 0 || $ses > 10 || $descs < 0 || $descs > 10){
        $_SESSION['ALERTA'] = "As notas de PSE devem estar entre 0 e 10.";
        header('Location: ./?treino='.$id_treino); exit;
    }

    $ratio = $descs != 0 ? $ses / $descs : 0;

    $data = $treino['data'];
    $dia_semana = (int)date('N', strtotime($data)); // 1 = segunda ... 7 = domingo
    $semana = @acha_semana($data);
    if(!$semana) $semana = 0;

    $sql_existe = "SELECT COUNT(*) AS n FROM pse_2024 WHERE id_atleta=".$id_atleta." AND id_treino=".$id_treino;
    $existe = mysqli_fetch_assoc(mysqli_query($con, $sql_existe));

    $atualizar = $existe && $existe['n'] > 0;
    if($atualizar){
        $sql2 = "UPDATE pse_2024 SET ses=".$ses.", descs=".$descs.", ratio=".$ratio.", dia_semana=".$dia_semana.", semana=".$semana
              ." WHERE id_atleta=".$id_atleta." AND id_treino=".$id_treino;
    } else {
        $sql2 = "INSERT INTO pse_2024 (id_atleta, id_treino, ses, descs, ratio, dia_semana, semana) VALUES ("
              .$id_atleta.", ".$id_treino.", ".$ses.", ".$descs.", ".$ratio.", ".$dia_semana.", ".$semana.")";
    }

    if(!mysqli_query($con, $sql2)){
        $_SESSION['ALERTA'] = "Erro ao enviar PSE! Por favor, verifique sua conexão e envie novamente.";
    } else {
        $_SESSION['MSG'] = "PSE do treino de ".date('d/m/Y', strtotime($data)).($atualizar ? " atualizada" : " registrada")." com sucesso!";
    }

    header('Location: ./?treino='.$id_treino);
