<?php
// Exporta para Excel todas as PSEs registradas (uma linha por atleta e treino). Só para o treinador (nível 2).
session_start();

if(!isset($_SESSION['ID'])){
    session_destroy();
    header("Location: ../index.php"); exit;
}
if($_SESSION['NIVEL'] != 2){
    header("Location: ../perfil/"); exit;
}

date_default_timezone_set('America/Sao_Paulo');
require_once '../db_con.php';
require_once '../common/xlsx.php';
require_once 'comum.php';

// GROUP BY evita linhas repetidas caso o mesmo atleta tenha respondido o mesmo treino mais de uma vez
$sql = "SELECT t.data, MAX(p.semana) AS semana, u.apelido, u.nome,
               MAX(p.ses) AS ses, MAX(p.descs) AS descs
        FROM pse_2024 p
        JOIN treinos t ON t.id = p.id_treino
        JOIN usuarios u ON u.id = p.id_atleta
        GROUP BY p.id_atleta, p.id_treino, t.data, u.apelido, u.nome
        ORDER BY t.data, u.apelido";
$res = mysqli_query($con, $sql);

$linhas = array(array('Data', 'Dia da semana', 'Semana', 'Atleta', 'Nome', 'PSE da Sessão', 'PSE do Descanso', 'Sessão / Descanso'));
while($res && $r = mysqli_fetch_assoc($res)){
    $ses = (int)$r['ses'];
    $descs = (int)$r['descs'];
    $linhas[] = array(
        new DateTime($r['data']),
        $PSE_DIAS_SEMANA[(int)date('N', strtotime($r['data']))],
        (int)$r['semana'],
        (string)$r['apelido'],
        (string)$r['nome'],
        $ses,
        $descs,
        $descs != 0 ? round($ses / $descs, 2) : ''
    );
}

envia_planilha($linhas, 'pse_'.date('Y-m-d'), 'PSE');
exit;
