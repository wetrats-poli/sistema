<?php
  session_start();

   // Verifica se existe ID da sessão
   if(!isset($_SESSION['ID'])){

    //Destrói a sessão por segurança
    session_destroy();

    //Redireciona para o login
    header("Location: ../index.php"); exit;
  }

  date_default_timezone_set('America/Sao_Paulo');
  $hoje=date('Y-m-d');

  require_once '../db_con.php';
  require_once 'comum.php';

  $id_atleta = (int)$_SESSION['ID'];

  // Treinos da temporada até hoje, com a PSE que o atleta já registrou (se houver)
  $sql = "SELECT t.id, t.data, p.ses, p.descs
          FROM treinos t
          LEFT JOIN (SELECT id_treino, MAX(ses) AS ses, MAX(descs) AS descs
                     FROM pse_2024 WHERE id_atleta=".$id_atleta." GROUP BY id_treino) p
            ON p.id_treino = t.id
          WHERE t.id >= ".PSE_PRIMEIRO_TREINO." AND t.data <= '".$hoje."'
          ORDER BY t.data DESC, t.id DESC";
  $res = mysqli_query($con, $sql);
  $treinos = array();
  while($res && $t = mysqli_fetch_assoc($res)) $treinos[] = $t;

  // Treino que já vem selecionado: o pedido na URL, senão o de hoje, senão o mais recente
  $selecionado = isset($_GET['treino']) ? (int)$_GET['treino'] : 0;
  if(!$selecionado && count($treinos) > 0) $selecionado = (int)$treinos[0]['id'];

  function rotulo_treino($t, $dias){
    $r = date('d/m/Y', strtotime($t['data'])).' ('.$dias[(int)date('N', strtotime($t['data']))].')';
    return $r.($t['ses'] === null ? ' – pendente' : ' – respondida');
  }
?>
<html lang="pt-BR">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <link rel="stylesheet" href="../common/stylesheets/bootstrap.css">
    <link rel="stylesheet" href="../common/stylesheets/bootstrap4.css">
    <link rel="stylesheet" href="../common/stylesheets/animate.css">
    <link rel="stylesheet" href="../common/stylesheets/style.css">
    <link rel="stylesheet" href="../common/stylesheets/style1.css">
    <link rel="icon" type="image/png" href="../common/images/favicon-32x32.png" sizes="32x32" />
    <title>Wetrats - PSE</title>
    <style>
        .tabela_pse { width: 100%; margin-top: 10px; }
        .tabela_pse th, .tabela_pse td { padding: 6px 8px; text-align: center; font-size: 16px; }
        .tabela_pse th { background-color: rgb(15, 15, 54); color: white; }
        .tabela_pse tr:nth-child(even) td { background-color: rgba(15, 15, 54, 0.07); }
        .tabela_pse .pendente { color: #b35c00; font-weight: bold; }
    </style>
</head>

<body>
    <div id="page">
        <nav class="fh5co-nav" id="menu-list" role="navigation">
            <div id="menu"></div>
        </nav>
        <div id="menus"></div>

        <div class="container-fluid" style="padding-top:60px;">
            <?php
                if (isset($_SESSION['ALERTA'])){
                    echo '<div class="alert alert-danger" role="alert">'.$_SESSION['ALERTA'].'</div>';
                    unset($_SESSION['ALERTA']);
                }
                if (isset($_SESSION['MSG'])){
                    echo '<div class="alert alert-success" role="alert">'.$_SESSION['MSG'].'</div>';
                    unset($_SESSION['MSG']);
                }
            ?>
            <div class="section_title_container">
                <div class="section_title light">
                    <div class="row">
                        <div class="col-6">
                            <h1>Percepção Subjetiva de Esforço</h1>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-9">
                <div class="cont_carac caracteristicas">
                    <div class="row">
                        <div class="col-12">
                            <h3>Percepção Subjetiva de Esforço - PSE</h3>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <h4>PSE da Sessão</h4>
                            <h5>Escala de 0 a 10. O valor deve representar o treino como <strong>um todo.</strong> Deve ser respondido com um intervalo de 30 minutos após o término do treino:</h5>
                            <ul>
                                <li>
                                    <h5><strong>0: </strong>Muito pouco intenso. Próximo a sensação de descanso ativo;</h5>
                                </li>
                                <li>
                                    <h5><strong>10: </strong>Extremamente intenso. Não necessariamente estar em estado de fadiga logo após o término do treino signifique que o treino foi extremamente intenso. Deve ser levado em consideração a sessão de treinamento como um todo;</h5>
                                </li>
                            </ul>
                            <h4>PSE do Descanso</h4>
                            <h5>Escala de 0 a 10. O valor deve representar sua recuperação inter treinos, ou seja, desde o término do treino de água do dia anterior até o início do seguinte. Não deve ser respondido em caso de falta no dia anterior. A recuperação compõe o complexo entre descanso e todas as outras atividades realizadas fora o treino de água:</h5>
                            <ul>
                                <li>
                                    <h5><strong>0: </strong>Descanso muito ruim. A sensação de casaço é igual ao do início do final do último treino (início do período de descanso);</h5>
                                </li>
                                <li>
                                    <h5><strong>10: </strong>Totalmente descansado;</h5>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="cont_carac caracteristicas">
                    <div class="row">
                        <div class="col-12">
                            <h4>Minhas PSEs</h4>
                            <h5>Esqueceu de responder algum treino ou quer corrigir uma nota? Clique em <strong>Responder</strong> ou <strong>Editar</strong> no treino.</h5>
                            <table class="tabela_pse">
                                <tr><th>Treino</th><th>PSE da Sessão</th><th>PSE do Descanso</th><th></th></tr>
                                <?php
                                    $mostrar = array_slice($treinos, 0, 30);
                                    foreach($mostrar as $t){
                                        $data = date('d/m/Y', strtotime($t['data'])).' ('.$PSE_DIAS_SEMANA[(int)date('N', strtotime($t['data']))].')';
                                        if($t['ses'] === null){
                                            echo '<tr><td>'.$data.'</td><td colspan="2" class="pendente">Pendente</td>'
                                                .'<td><button type="button" class="btn btn-primary btn-sm" onclick="escolheTreino('.$t['id'].')">Responder</button></td></tr>';
                                        } else {
                                            echo '<tr><td>'.$data.'</td><td>'.(int)$t['ses'].'</td><td>'.(int)$t['descs'].'</td>'
                                                .'<td><button type="button" class="btn btn-secondary btn-sm" onclick="escolheTreino('.$t['id'].')">Editar</button></td></tr>';
                                        }
                                    }
                                    if(count($treinos) == 0) echo '<tr><td colspan="4">Nenhum treino cadastrado ainda.</td></tr>';
                                ?>
                            </table>
                            <?php if(count($treinos) > 30) echo '<h5 style="font-size:16px; margin-top:6px;">Mostrando os 30 treinos mais recentes. Para treinos mais antigos, escolha a data no formulário ao lado.</h5>'; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-3">
                <div class="cont_carac formu" style="margin-left: -25px;" id="formulario">
                    <form class="form-group" id="form_carac" method="post" action="db.php">

                        <h4>PSE</h4>
                        <div class="row">
                            <label for="id_treino">Treino</label>
                            <select class="form-control" style="width:15.5rem; margin-bottom:7px; margin-left:1rem;" name="id_treino" id="id_treino" required>
                                <?php
                                    foreach($treinos as $t){
                                        echo '<option value="'.$t['id'].'"'
                                            .' data-ses="'.($t['ses'] === null ? '' : (int)$t['ses']).'"'
                                            .' data-descs="'.($t['ses'] === null ? '' : (int)$t['descs']).'"'
                                            .((int)$t['id'] == $selecionado ? ' selected' : '').'>'
                                            .rotulo_treino($t, $PSE_DIAS_SEMANA).'</option>';
                                    }
                                ?>
                            </select>
                        </div>
                        <div class="row">
                            <label for="ses">PSE da Sessão</label>
                            <input type="number" min=0 max=10 class="form-control" style="width:30%; margin-bottom:5px; margin-left: 18px;" name="ses" id="ses" required>
                        </div>

                        <div class="row">
                            <label for="descs">PSE do Descanso</label>
                            <input type="number" min=0 max=10 class="form-control" style="width:30%; margin-bottom:7px;" name="descs" id="descs">
                        </div>
                        <button class="btn btn-primary" type="submit" id="botao_enviar">Enviar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>


    <!-- jQuery -->
    <script src="../common/js/jquery.min.js"></script>
    <!-- Bootstrap -->
    <script src="../common/js/bootstrap.min.js"></script>
    <!-- Placeholder -->
    <script src="../common/js/jquery.placeholder.min.js"></script>
    <!-- Waypoints -->
    <script src="../common/js/jquery.waypoints.min.js"></script>
    <!-- Main JS -->
    <script src="../common/js/main.js"></script>
    <script>
        $("#menu").load("../common/menu/menu.html #menu_");
        $("#menus").load("../common/menu/menu.html #side_menu");

        // Preenche o formulário com a PSE já registrada no treino escolhido (se houver)
        function preencheFormulario() {
            var opcao = $("#id_treino option:selected");
            var ses = opcao.data("ses");
            $("#ses").val(ses === "" || ses === undefined ? "" : ses);
            var descs = opcao.data("descs");
            $("#descs").val(descs === "" || descs === undefined ? "" : descs);
            $("#botao_enviar").text(ses === "" || ses === undefined ? "Enviar" : "Salvar alteração");
        }

        function escolheTreino(id) {
            $("#id_treino").val(id);
            preencheFormulario();
            document.getElementById("formulario").scrollIntoView({ behavior: "smooth" });
            $("#ses").focus();
        }

        $("#id_treino").on("change", preencheFormulario);
        preencheFormulario();
    </script>
</body>

</html>
