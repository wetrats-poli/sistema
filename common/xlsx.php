<?php
// Gera e envia uma planilha do Excel (.xlsx) para download, sem bibliotecas externas.
// $linhas: lista de linhas; a primeira é o cabeçalho (sai em negrito).
// Números (int/float) viram células numéricas, DateTime vira data; o resto vira texto.
// Se o servidor não tiver suporte a zip, envia um CSV com ; que o Excel em português abre direto.

function coluna_xlsx($n){
    // 0 -> A, 25 -> Z, 26 -> AA...
    $letras = '';
    $n++;
    while ($n > 0) {
        $resto = ($n - 1) % 26;
        $letras = chr(ord('A') + $resto) . $letras;
        $n = intdiv($n - 1, 26);
    }
    return $letras;
}

function texto_xml($t){
    return htmlspecialchars((string)$t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// Monta o conteúdo da planilha (sheet1.xml); a primeira linha usa o estilo 1 (negrito)
function planilha_xml($linhas){
    $num_colunas = 1;
    foreach ($linhas as $linha) $num_colunas = max($num_colunas, count($linha));

    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
         . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
         . '<cols><col min="1" max="'.$num_colunas.'" width="14" customWidth="1"/></cols>'
         . '<sheetData>';
    foreach ($linhas as $r => $linha) {
        $xml .= '<row r="'.($r + 1).'">';
        foreach (array_values($linha) as $c => $valor) {
            $ref = coluna_xlsx($c).($r + 1);
            $estilo = $r == 0 ? ' s="1"' : '';
            if ($valor === null || $valor === '') continue;
            if ($valor instanceof DateTime) {
                // Data do Excel: dias desde 30/12/1899, com o formato de data (estilo 2)
                $serial = (int)floor((strtotime($valor->format('Y-m-d').' 00:00:00 UTC')) / 86400) + 25569;
                $xml .= '<c r="'.$ref.'" s="2"><v>'.$serial.'</v></c>';
            }
            elseif (is_int($valor) || is_float($valor)) $xml .= '<c r="'.$ref.'"'.$estilo.'><v>'.$valor.'</v></c>';
            else $xml .= '<c r="'.$ref.'"'.$estilo.' t="inlineStr"><is><t>'.texto_xml($valor).'</t></is></c>';
        }
        $xml .= '</row>';
    }
    return $xml . '</sheetData></worksheet>';
}

function envia_planilha($linhas, $nome_arquivo, $nome_aba){
    if (class_exists('ZipArchive')) {
        $arquivo = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($arquivo, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="'.texto_xml($nome_aba).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="14" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>'
            . '</styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', planilha_xml($linhas));
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="'.$nome_arquivo.'.xlsx"');
        header('Content-Length: '.filesize($arquivo));
        readfile($arquivo);
        unlink($arquivo);
    } else {
        // Sem suporte a zip no servidor: CSV com ; e BOM UTF-8, que o Excel em português abre direto
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="'.$nome_arquivo.'.csv"');
        echo "\xEF\xBB\xBF";
        $saida = fopen('php://output', 'w');
        foreach ($linhas as $linha) {
            // Excel em português usa vírgula como separador decimal
            foreach ($linha as $i => $valor) {
                if (is_float($valor)) $linha[$i] = str_replace('.', ',', (string)$valor);
                elseif ($valor instanceof DateTime) $linha[$i] = $valor->format('d/m/Y');
            }
            fputcsv($saida, $linha, ';');
        }
        fclose($saida);
    }
}
