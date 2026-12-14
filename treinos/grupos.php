<?php
// Funções compartilhadas para o treino do Grupo 2 (tabela treinos_grupo2).
// O Grupo 1 continua sendo o treino da tabela treinos, como sempre foi.

// Executa uma consulta que pode falhar (ex.: tabela treinos_grupo2 ainda não criada) sem derrubar a página.
function consulta_segura($con, $sql){
    try {
        return mysqli_query($con, $sql);
    } catch (Throwable $e) {
        return false;
    }
}

// Carrega o treino do Grupo 2 de um treino. Retorna array ou null se não existir.
function carrega_grupo2($con, $id_treino){
    $res = consulta_segura($con, "SELECT * FROM treinos_grupo2 WHERE id_treino=".(int)$id_treino);
    if (!$res) return null;
    $row = mysqli_fetch_assoc($res);
    return $row ? $row : null;
}

// Salva a foto enviada no campo $campo. Retorna o nome do arquivo gravado ou null.
function salva_foto_treino($campo, $data, $sufixo){
    if (!isset($_FILES[$campo]) || strlen($_FILES[$campo]['name']) == 0) return null;
    $extensao = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));
    if (!in_array($extensao, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) return null;
    $novo_nome = "treino".$data.$sufixo.".".$extensao;
    move_uploaded_file($_FILES[$campo]['tmp_name'], "../common/uploads/treinos/".$novo_nome);
    return $novo_nome;
}

// Mesmo tratamento de aspas que o treino do Grupo 1 recebe.
function limpa_texto_treino($texto){
    $texto = str_replace('"', 's', $texto);
    return str_replace("'", "min", $texto);
}

// Diz se o bloco do Grupo 2 foi preenchido no formulário.
function grupo2_preenchido($foto_existente = ''){
    if (trim($_POST['treino_g2']) != '' || trim($_POST['serie_controle_g2']) != '') return true;
    if ((int)$_POST['total_g2'] > 0) return true;
    foreach (array('A1', 'A2', 'A3', 'AN', 'FO') as $z) {
        if ((int)$_POST[$z.'_g2'] > 0) return true;
    }
    if (metragem_tecnica_preenchida('_g2')) return true;
    if (isset($_FILES['foto_g2']) && strlen($_FILES['foto_g2']['name']) > 0) return true;
    return strlen($foto_existente) > 3;
}

// Cria a tabela do Grupo 2 se ela ainda não existir (mesmo script de sql/2026-10-treinos_grupo2.sql).
// Assim o recurso funciona logo após a publicação, sem precisar rodar o SQL à mão.
function garante_tabela_grupo2($con){
    return consulta_segura($con, "CREATE TABLE IF NOT EXISTS `treinos_grupo2` (
        `id` INT NOT NULL AUTO_INCREMENT,
        `id_treino` INT NOT NULL,
        `nome_foto` VARCHAR(255) DEFAULT NULL,
        `treino` TEXT,
        `serie_controle` VARCHAR(255) DEFAULT NULL,
        `tipo` VARCHAR(50) DEFAULT NULL,
        `total` INT NOT NULL DEFAULT 0,
        `A1` INT NOT NULL DEFAULT 0,
        `A2` INT NOT NULL DEFAULT 0,
        `A3` INT NOT NULL DEFAULT 0,
        `AN` INT NOT NULL DEFAULT 0,
        `FO` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_treino` (`id_treino`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Metragem por tipo de nado/material (tabela treinos_metragem_tecnica, uma linha por treino e grupo).
// Chave = coluna do banco e sufixo do campo do formulário; valor = rótulo mostrado na tela.
function campos_metragem_tecnica(){
    return array('crawl' => 'Crawl', 'estilo' => 'Estilo', 'livre' => 'Livre', 'braco' => 'Braço',
                 'perna' => 'Perna', 'pqd' => 'PQD', 'pp' => 'PP', 'palmar' => 'Palmar');
}

// Cria a tabela das metragens por tipo se ela ainda não existir (mesmo script de sql/2026-12-treinos_metragem_tecnica.sql).
function garante_tabela_metragem_tecnica($con){
    return consulta_segura($con, "CREATE TABLE IF NOT EXISTS `treinos_metragem_tecnica` (
        `id` INT NOT NULL AUTO_INCREMENT,
        `id_treino` INT NOT NULL,
        `grupo` TINYINT NOT NULL DEFAULT 1,
        `crawl` INT NOT NULL DEFAULT 0,
        `estilo` INT NOT NULL DEFAULT 0,
        `livre` INT NOT NULL DEFAULT 0,
        `braco` INT NOT NULL DEFAULT 0,
        `perna` INT NOT NULL DEFAULT 0,
        `pqd` INT NOT NULL DEFAULT 0,
        `pp` INT NOT NULL DEFAULT 0,
        `palmar` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_treino_grupo` (`id_treino`, `grupo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Carrega as metragens por tipo de um treino/grupo. Retorna array (chaves de campos_metragem_tecnica) ou null.
function carrega_metragem_tecnica($con, $id_treino, $grupo){
    $res = consulta_segura($con, "SELECT * FROM treinos_metragem_tecnica WHERE id_treino=".(int)$id_treino." AND grupo=".(int)$grupo);
    if (!$res) return null;
    $row = mysqli_fetch_assoc($res);
    return $row ? $row : null;
}

// Diz se algum campo de metragem por tipo do grupo ($sufixo "" ou "_g2") foi preenchido com valor maior que zero.
function metragem_tecnica_preenchida($sufixo){
    foreach (campos_metragem_tecnica() as $campo => $nome) {
        if (isset($_POST['mt_'.$campo.$sufixo]) && (int)$_POST['mt_'.$campo.$sufixo] > 0) return true;
    }
    return false;
}

// Grava (insere ou atualiza) as metragens por tipo enviadas no formulário. Retorna true se deu certo.
function salva_metragem_tecnica($con, $id_treino, $grupo, $sufixo){
    garante_tabela_metragem_tecnica($con);
    $campos = array_keys(campos_metragem_tecnica());
    $valores = array();
    foreach ($campos as $campo) {
        $valores[] = isset($_POST['mt_'.$campo.$sufixo]) ? max(0, (int)$_POST['mt_'.$campo.$sufixo]) : 0;
    }
    $atualiza = array();
    foreach ($campos as $campo) $atualiza[] = $campo."=VALUES(".$campo.")";
    $sql = "INSERT INTO treinos_metragem_tecnica (id_treino, grupo, ".implode(', ', $campos).")
            VALUES (".(int)$id_treino.", ".(int)$grupo.", ".implode(', ', $valores).")
            ON DUPLICATE KEY UPDATE ".implode(', ', $atualiza);
    return consulta_segura($con, $sql) ? true : false;
}

// Apaga as metragens por tipo de um treino (de um grupo só, ou dos dois se $grupo for null).
function apaga_metragem_tecnica($con, $id_treino, $grupo = null){
    $sql = "DELETE FROM treinos_metragem_tecnica WHERE id_treino=".(int)$id_treino;
    if ($grupo !== null) $sql .= " AND grupo=".(int)$grupo;
    return consulta_segura($con, $sql);
}

// Grava (insere ou atualiza) o treino do Grupo 2. Retorna true se deu certo.
function salva_grupo2($con, $id_treino, $data){
    garante_tabela_grupo2($con);
    $existente = carrega_grupo2($con, $id_treino);
    $foto = salva_foto_treino('foto_g2', $data, '_g2');
    if ($foto === null) $foto = $existente ? $existente['nome_foto'] : '';

    $treino = limpa_texto_treino($_POST['treino_g2']);
    $serie = $_POST['serie_controle_g2'];
    $tipo = isset($_POST['tipo_g2']) ? $_POST['tipo_g2'] : '';
    $total = (int)$_POST['total_g2'];
    $a1 = (int)$_POST['A1_g2'];
    $a2 = (int)$_POST['A2_g2'];
    $a3 = (int)$_POST['A3_g2'];
    $an = (int)$_POST['AN_g2'];
    $fo = (int)$_POST['FO_g2'];

    $sql = "INSERT INTO treinos_grupo2 (id_treino, nome_foto, treino, serie_controle, tipo, total, A1, A2, A3, AN, FO)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE nome_foto=VALUES(nome_foto), treino=VALUES(treino), serie_controle=VALUES(serie_controle),
            tipo=VALUES(tipo), total=VALUES(total), A1=VALUES(A1), A2=VALUES(A2), A3=VALUES(A3), AN=VALUES(AN), FO=VALUES(FO)";
    try {
        $stmt = mysqli_prepare($con, $sql);
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "issssiiiiii", $id_treino, $foto, $treino, $serie, $tipo, $total, $a1, $a2, $a3, $an, $fo);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    } catch (Throwable $e) {
        return false;
    }
}

// Desenha o bloco de campos de um treino.
// $sufixo: "" para o Grupo 1 e "_g2" para o Grupo 2 (vai no final do name de cada campo).
// $v: valores atuais (chaves: treino, serie_controle, tipo, total, A1, A2, A3, AN, FO).
// $tecnica: false esconde a metragem por tipo (Crawl, Estilo...); um array (pode ser vazio) mostra os campos com esses valores.
function bloco_treino_grupo($sufixo, $titulo, $v = array(), $obrigatorio = true, $tecnica = false){
    $req = $obrigatorio ? 'required' : '';
    $val = function($k, $padrao = '') use ($v){
        return isset($v[$k]) && $v[$k] !== '' ? htmlspecialchars($v[$k]) : $padrao;
    };
    $tipo = isset($v['tipo']) ? $v['tipo'] : '';
    $sel = function($op) use ($tipo){ return $tipo == $op ? 'selected' : ''; };
    $zonas = array('A1' => 'Z1', 'A2' => 'Z2', 'A3' => 'Z3', 'AN' => 'Z4', 'FO' => 'Z5');
    ?>
        <div class="row" style="padding-left:20px;">
            <h2><?php echo $titulo ?></h2>
        </div>

        <div class="row form-group">
        <div class="col-6">
                <label for="foto<?php echo $sufixo ?>"><b>Treino:</b></label>
                <input class="form-control" type="file" placeholder="Selecione uma foto" name="foto<?php echo $sufixo ?>" accept="image/*" >
                <textarea class="form-control" type="text" rows="5" placeholder="Ou digite aqui..." name="treino<?php echo $sufixo ?>"><?php echo $val('treino') ?></textarea>
        </div>

        <div class="col-6">
          <div class="row form-group">
          <?php foreach ($zonas as $campo => $nome) { ?>
              <div class="col-2">
                <label for="<?php echo $campo.$sufixo ?>"><b><?php echo $nome ?>:</b></label>
                <input class="form-control" type="number" placeholder="<?php echo $nome ?>..." name="<?php echo $campo.$sufixo ?>" value="<?php echo $val($campo, 0) ?>" <?php echo $req ?>>
              </div>
          <?php } ?>
          </div>

                <label for="total<?php echo $sufixo ?>"><b>Metragem total:</b></label>
                <input class="form-control" type="number" placeholder="Metragem..." name="total<?php echo $sufixo ?>" value="<?php echo $val('total') ?>" <?php echo $req ?>>

          <?php if (is_array($tecnica)) { ?>
          <div style="padding-top:15px;"><b>Metragem por tipo:</b></div>
          <div class="row form-group">
          <?php foreach (campos_metragem_tecnica() as $campo => $nome) {
              $valor = isset($tecnica[$campo]) ? (int)$tecnica[$campo] : 0; ?>
              <div class="col-3">
                <label for="mt_<?php echo $campo.$sufixo ?>"><b><?php echo $nome ?>:</b></label>
                <input class="form-control" type="number" min="0" placeholder="<?php echo $nome ?>..." name="mt_<?php echo $campo.$sufixo ?>" id="mt_<?php echo $campo.$sufixo ?>" value="<?php echo $valor ?>">
              </div>
          <?php } ?>
          </div>
          <?php } ?>
        </div>
        </div>

        <div class="row" style="padding-left:20px;padding-top:20px;">
            <h2>Série controle</h2>
            <hr>
        </div>

        <div class="row form-group">
            <div class="col-sm-6 col-md-6">
                <label for="serie_controle<?php echo $sufixo ?>"><b>Descrição:</b></label>
                <input class="form-control" type="text" placeholder="Insira uma descrição para a série ..." name="serie_controle<?php echo $sufixo ?>" value="<?php echo $val('serie_controle') ?>">
            </div>

            <div class="col-sm-6 col-md-6">
                <label for="tipo<?php echo $sufixo ?>"><b>Tipo:</b></label>
                <select class="form-control" name="tipo<?php echo $sufixo ?>">
                    <option value=" " <?php echo $sel(' ') ?>> </option>
                    <option value="BT" <?php echo $sel('BT') ?>>BT</option>
                    <option value="Tiro" <?php echo $sel('Tiro') ?>>Tiro</option>
                    <option value="Melhor media" <?php echo $sel('Melhor media') ?>>Melhor média</option>
                </select>
            </div>
        </div>
    <?php
}

// Conteúdo (botão ou links) de um treino na lista de treinos.
// $g2 é o treino do Grupo 2 (array com nome_foto, treino e total) ou null quando o dia tem só um treino.
// Com os dois treinos, vira um único botão "Visualizar" que mostra os dois grupos.
// $i é o contador de ids dos botões da página.
function celula_treino_html($nome_foto, $descricao, $metragem, $date, &$i, $g2 = null){
    $dia = date_format($date, "d/m/Y");
    if ($g2 === null) {
        //caso o treino seja enviado por foto
        if (strlen($nome_foto) > 3) {
            return '<div><a href="../common/uploads/treinos/'.$nome_foto.'"><u>Visualizar</u></a> <a href="../common/uploads/treinos/'.$nome_foto.'" download="treino'.$dia.'"><u>Baixar</u></a></div>';
        }
        //caso o treino seja digitado
        $conteudo = 'Treino do dia: '.$dia.'<br>'.$descricao.'<br>TOTAL: '.$metragem;
    } else {
        $conteudo = 'Treino do dia: '.$dia
            .'<hr><b>Grupo 1</b><br>'.conteudo_treino_modal($nome_foto, $descricao, $metragem, $dia)
            .'<hr><b>Grupo 2</b><br>'.conteudo_treino_modal($g2['nome_foto'], str_replace('"', ' `` ', $g2['treino']), $g2['total'], $dia);
    }
    $html = '<div><button style="color:#000000;" id="'.$i.'" class="treino" onclick="exibe(this.id)" value="'.$conteudo.'" type="button" href="#">Visualizar</button></div>';
    $i += 1;
    return $html;
}

// Texto de um treino dentro do modal: links da foto ou a descrição digitada, seguidos do total.
function conteudo_treino_modal($nome_foto, $descricao, $metragem, $dia){
    if (strlen($nome_foto) > 3) {
        return "<a href='../common/uploads/treinos/".$nome_foto."'><u>Visualizar foto</u></a> <a href='../common/uploads/treinos/".$nome_foto."' download='treino".$dia."'><u>Baixar</u></a><br>TOTAL: ".$metragem;
    }
    return $descricao.'<br>TOTAL: '.$metragem;
}

// Soma das metragens por zona em cada semana (1 até $semana_atual), para o Grupo 1 (tabela treinos) ou o Grupo 2 (treinos_grupo2).
// Z1=A1, Z2=A2, Z3=A3, Z4=AN, Z5=FO. Retorna array com uma lista de valores por zona.
function zonas_por_semana($con, $semana_atual, $grupo){
    $zonas = array('A1' => array(), 'A2' => array(), 'A3' => array(), 'AN' => array(), 'FO' => array());
    for($sem = 1; $sem <= $semana_atual; $sem++){
        if ($grupo == 2) {
            $sql = "SELECT SUM(g.A1), SUM(g.A2), SUM(g.A3), SUM(g.AN), SUM(g.FO) FROM treinos_grupo2 g INNER JOIN treinos t ON t.id = g.id_treino WHERE t.semana=$sem";
        } else {
            $sql = "SELECT SUM(A1), SUM(A2), SUM(A3), SUM(AN), SUM(FO) FROM treinos WHERE semana=$sem";
        }
        $res = consulta_segura($con, $sql);
        $r = $res ? mysqli_fetch_array($res) : array(0, 0, 0, 0, 0);
        $zonas['A1'][] = (int)$r[0];
        $zonas['A2'][] = (int)$r[1];
        $zonas['A3'][] = (int)$r[2];
        $zonas['AN'][] = (int)$r[3];
        $zonas['FO'][] = (int)$r[4];
    }
    return $zonas;
}
?>
