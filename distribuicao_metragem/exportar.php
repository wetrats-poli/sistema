<?php
// Exporta para Excel (.xlsx) a metragem por zona de cada semana, para o Grupo 1 e o Grupo 2.
session_start();

// Verifica se existe ID da sessão
if(!isset($_SESSION['ID'])){
    session_destroy();
    header("Location: ../index.php"); exit;
}

include '../preparacao_fisica/prog_semanas.php';
require_once '../db_con.php';
require_once '../treinos/grupos.php';
require_once '../common/xlsx.php';

date_default_timezone_set('America/Sao_Paulo');
$semana_atual = acha_semana(date("Y-m-d"));

$grupos = array(1 => zonas_por_semana($con, $semana_atual, 1), 2 => zonas_por_semana($con, $semana_atual, 2));

// Uma linha por semana e grupo; semanas sem nenhum treino (nos dois grupos) ficam de fora
$linhas = array(array('Semana', 'Grupo', 'Z1 (m)', 'Z2 (m)', 'Z3 (m)', 'Z4 (m)', 'Z5 (m)', 'Total (m)'));
for ($sem = 1; $sem <= $semana_atual; $sem++) {
    $i = $sem - 1;
    $total_semana = 0;
    foreach ($grupos as $z) {
        $total_semana += $z['A1'][$i] + $z['A2'][$i] + $z['A3'][$i] + $z['AN'][$i] + $z['FO'][$i];
    }
    if ($total_semana == 0) continue;
    foreach ($grupos as $g => $z) {
        $linhas[] = array('S'.$sem, 'Grupo '.$g, $z['A1'][$i], $z['A2'][$i], $z['A3'][$i], $z['AN'][$i], $z['FO'][$i],
                          $z['A1'][$i] + $z['A2'][$i] + $z['A3'][$i] + $z['AN'][$i] + $z['FO'][$i]);
    }
}

$nome_arquivo = 'distribuicao_metragem_grupos_'.date('Y-m-d');

envia_planilha($linhas, $nome_arquivo, 'Distribuição');
exit;
