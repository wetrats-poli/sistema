<?php
ob_start();

session_start();
// Conexão com o servidor MySQL
require_once '../db_con.php';
require_once './grupos.php';

$tabela = "treinos";
if($_SESSION['ID']==81){
    $tabela = "treinos_17";
}


$sql = 'DELETE from '.$tabela.' WHERE id="'.$_GET['id'].'"' ;
$sql2 = 'DELETE from presencas WHERE id_treino="'.$_GET['id'].'"';
$sql3 = 'DELETE from pse WHERE id_treino="'.$_GET['id'].'"';

if($_SESSION['ID']!=81){
    if (mysqli_query($con,$sql2)){
        if(mysqli_query($con,$sql)){
            consulta_segura($con, "DELETE FROM treinos_grupo2 WHERE id_treino=".(int)$_GET['id']);
            apaga_metragem_tecnica($con, $_GET['id']);
            mysqli_query($con,$sql3);
            $_SESSION['ALERTA'] = "Treino do dia:".$_GET['data']." excluído com sucesso.";
            //echo "<div id='meta'><meta http-equiv='refresh' content='1'></div>";
            //echo "<script>$(window).on('load', function(){ $('#meta').empty(); $(window.document.location).attr('href', './');});</script>";
            header("Location: ./index.php"); exit;
        }
        else {
            $_SESSION['ALERTA'] = "Falha ao excluir o treino. Contate o DM.";
            //echo "<div id='meta'><meta http-equiv='refresh' content='1'></div>";
            //echo "<script>$(window).on('load', function(){ $('#meta').empty(); $(window.document.location).attr('href', './');});</script>";
            header("Location: ./index.php"); exit;
        }    
    }
    else {
        $_SESSION['ALERTA'] = "Falha ao excluir o treino. Contate o DM.";
        //echo "<div id='meta'><meta http-equiv='refresh' content='1'></div>";
        //echo "<script>$(window).on('load', function(){ $('#meta').empty(); $(window.document.location).attr('href', './');});</script>";
        header("Location: ./index.php"); exit;
    }
}
else{
    if(mysqli_query($con,$sql)){
        $_SESSION['ALERTA'] = "Treino do dia:".$_GET['data']." excluído com sucesso.";
        //echo "<div id='meta'><meta http-equiv='refresh' content='1'></div>";
        //echo "<script>$(window).on('load', function(){ $('#meta').empty(); $(window.document.location).attr('href', './');});</script>";
        header("Location: ./index.php"); exit;
    }
    else {
        $_SESSION['ALERTA'] = "Falha ao excluir o treino. Contate o DM.";
        //echo "<div id='meta'><meta http-equiv='refresh' content='1'></div>";
        //echo "<script>$(window).on('load', function(){ $('#meta').empty(); $(window.document.location).attr('href', './');});</script>";
        header("Location: ./index.php"); exit;
    }    

}    

ob_end_flush();
?>