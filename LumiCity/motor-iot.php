<?php
declare(strict_types=1);
// Ambiente acadêmico local. Execute SOMENTE pela linha de comando (CLI).
if (PHP_SAPI !== 'cli') {http_response_code(403);exit;}
require __DIR__.'/includes/bootstrap.php';
function run_cycle(PDO $db): array {
 $devices=$db->query("SELECT d.id,d.device_id,d.luminaria_id,l.potencia_nominal_w,COALESCE(c.cenario,'normal') cenario FROM dispositivos d JOIN luminarias l ON l.id=d.luminaria_id JOIN postes p ON p.id=l.poste_id LEFT JOIN simulacao_config c ON c.dispositivo_id=d.id WHERE d.ativo=1 AND p.ativo=1 ORDER BY d.id LIMIT 500")->fetchAll();
 $out=['total'=>0,'alertas_novos'=>0,'erros'=>0];
 foreach($devices as $d){
  $scenario=$d['cenario'];$nom=max(1,(float)$d['potencia_nominal_w']);
  $voltage=round(218+random_int(0,40)/10,2);
  $power=$scenario==='falha'?0.0:($scenario==='consumo'?round($nom*(1.75+random_int(0,20)/100),3):round($nom*(.93+random_int(0,14)/100),3));
  $amp=round($power/$voltage,3);
  $lux=$scenario==='falha'?random_int(0,3):random_int(70,94);
  $state=$scenario==='falha'?'falha':'ligada';
  $tipo=$scenario==='falha'?'possivel_falha':($scenario==='consumo'?'consumo_anormal':'normal');
  $score=$scenario==='falha'?.90:($scenario==='consumo'?.78:.05);
  $why=$tipo==='normal'?'Leitura simulada dentro da faixa de referência; sem anomalia.':($tipo==='possivel_falha'?'Ausência de corrente e luminosidade simuladas; requer conferência humana.':'Potência simulada superior a 150% da referência nominal; requer conferência humana.');
  $started=microtime(true);
  try {
   $db->beginTransaction();
   $timestamp=gmdate('Y-m-d H:i:s').'.'.sprintf('%03d',random_int(0,999));
   $q=$db->prepare('INSERT INTO medicoes (dispositivo_id,timestamp_medicao,luminosidade,corrente,tensao,consumo_energia,presenca,estado_luminaria,origem) VALUES (?,?,?,?,?,?,?,?,?)');
   $q->execute([$d['id'],$timestamp,$lux,$amp,$voltage,$power,random_int(0,1),$state,'simulada']);
   $mid=(int)$db->lastInsertId();
   $q=$db->prepare('INSERT INTO analises_ia (medicao_id,tipo,score,justificativa,latencia_ms,qualidade) VALUES (?,?,?,?,?,?)');
   $q->execute([$mid,$tipo,$score,$why,max(0,(int)round(1000*(microtime(true)-$started))),'suficiente']);
   $aid=(int)$db->lastInsertId();
   if($tipo!=='normal'){
    // Não duplicar alertas abertos para a mesma luminária e categoria.
    $q=$db->prepare("SELECT id FROM ocorrencias WHERE luminaria_id=? AND titulo=? AND status IN ('pendente','confirmada') LIMIT 1");$q->execute([$d['luminaria_id'],$tipo]);
    if(!$q->fetchColumn()){$q=$db->prepare("INSERT INTO ocorrencias (luminaria_id,analise_id,titulo,descricao,status) VALUES (?,?,?,?,'pendente')");$q->execute([$d['luminaria_id'],$aid,$tipo,$why]);$out['alertas_novos']++;}
   }
   $db->commit();$out['total']++;
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$out['erros']++;fwrite(STDERR,"Falha no dispositivo {$d['device_id']}: {$e->getMessage()}\n");}
 }
 return $out;
}
try{$db=db();$res=run_cycle($db);echo gmdate('Y-m-d H:i:s')." UTC | {$res['total']} medições, {$res['alertas_novos']} novos alertas, {$res['erros']} erros.\n";if($res['erros'])exit(2);}catch(Throwable $e){fwrite(STDERR,"Motor IoT: {$e->getMessage()}\n");exit(1);}
