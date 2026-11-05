<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/bootstrap.php';

// V3: configuração por categoria e códigos Unicode estáveis.
function reference_watts(string $kind): float {return match($kind){'poste_led'=>120.0,'luminaria_led'=>60.0,'luminaria_convencional'=>150.0,default=>100.0};}
function post_code(string $bairro,int $id): string {
 $clean=mb_strtoupper(trim($bairro),'UTF-8');$clean=preg_replace('/[^\p{L}\p{N}]+/u','-',$clean);$clean=trim((string)$clean,'-');
 return 'POSTE-'.mb_substr($clean?:'BAIRRO',0,24,'UTF-8').'-'.str_pad((string)$id,4,'0',STR_PAD_LEFT);
}
function ensure_post(PDO $db,int $id): array {$q=$db->prepare('SELECT * FROM postes WHERE id=? AND ativo=1');$q->execute([$id]);$p=$q->fetch();if(!$p)jsonout(['erro'=>'Equipamento não encontrado ou arquivado'],404);return $p;}

$action=$_GET['action']??'health';$method=$_SERVER['REQUEST_METHOD'];
try {
if($action==='health') { try {$d=db();$d->query('SELECT 1');jsonout(['api'=>'ok','database'=>'conectado']);} catch(Throwable $e){jsonout(['api'=>'ok','database'=>'não conectado','instrucoes'=>'Configure banco MariaDB e variáveis DB_HOST, DB_NAME, DB_PORT, DB_USER e DB_PASSWORD']);} }
// Login Google: desabilitado até configurar GOOGLE_CLIENT_ID no ambiente local.
if($action==='google_config'){
 $id=trim(envv('GOOGLE_CLIENT_ID'));jsonout(['enabled'=>$id!=='','client_id'=>$id]);
}
if($action==='google_auth'&&$method==='POST'){
 $clientId=trim(envv('GOOGLE_CLIENT_ID'));
 if($clientId==='')jsonout(['erro'=>'Login Google não configurado no servidor'],503);
 $v=body();$credential=(string)($v['credential']??'');
 if(strlen($credential)<100||strlen($credential)>12000)jsonout(['erro'=>'Token Google inválido'],422);
 // Serviço oficial do Google valida assinatura, audiência e expiração do ID token.
 if(!function_exists('curl_init'))jsonout(['erro'=>'Habilite a extensão cURL do PHP'],503);
 $ch=curl_init('https://oauth2.googleapis.com/tokeninfo?id_token='.rawurlencode($credential));
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
 $resp=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if($resp===false||$status!==200)jsonout(['erro'=>'Não foi possível confirmar a identidade com o Google'],401);
 $claims=json_decode($resp,true);
 if(!is_array($claims)||!hash_equals($clientId,(string)($claims['aud']??''))||!in_array(($claims['iss']??''),['accounts.google.com','https://accounts.google.com'],true)||((int)($claims['exp']??0)<=time())||!in_array($claims['email_verified']??'', ['true',true,'1',1],true))jsonout(['erro'=>'Identidade Google não verificada'],401);
 $sub=(string)($claims['sub']??'');$email=(string)($claims['email']??'');$name=mb_substr(trim((string)($claims['name']??'Cidadão')),0,120);
 if(!preg_match('/^\d{8,35}$/',$sub)||!filter_var($email,FILTER_VALIDATE_EMAIL))jsonout(['erro'=>'Dados da conta Google inválidos'],401);
 $db=db();$u=null;
 $q=$db->prepare('SELECT * FROM usuarios WHERE google_sub=? LIMIT 1');$q->execute([$sub]);$u=$q->fetch();
 $intent=(string)($v['intent']??'login');
 if($intent==='link'){
   $current=require_user();csrf_check();
   if($u&&(int)$u['id']!==(int)$current['id'])jsonout(['erro'=>'Conta Google vinculada a outro usuário'],409);
   $q=$db->prepare('SELECT id FROM usuarios WHERE email=? LIMIT 1');$q->execute([$email]);$existing=$q->fetchColumn();
   if($existing&&(int)$existing!==(int)$current['id'])jsonout(['erro'=>'Este e-mail está em outra conta LumiCity'],409);
   $q=$db->prepare('UPDATE usuarios SET google_sub=? WHERE id=?');$q->execute([$sub,$current['id']]);
   audit($db,(int)$current['id'],'vincular_google','usuarios',(string)$current['id']);jsonout(['vinculado'=>true]);
 }
 if(!$u){
   $q=$db->prepare('SELECT id FROM usuarios WHERE email=? LIMIT 1');$q->execute([$email]);
   if($q->fetchColumn())jsonout(['erro'=>'Este e-mail já possui conta. Entre com sua senha e vincule o Google em Meu perfil.'],409);
   if((int)$db->query('SELECT COUNT(*) FROM usuarios')->fetchColumn()===0)jsonout(['erro'=>'Crie primeiro a conta de administrador pelo cadastro inicial'],403);
   $uid=execid($db,'INSERT INTO usuarios(nome,email,senha_hash,perfil,google_sub) VALUES (?,?,?,?,?)',[$name,$email,password_hash(bin2hex(random_bytes(48)),PASSWORD_DEFAULT),'cidadao',$sub]);
   audit($db,$uid,'cadastro_google_cidadao','usuarios',(string)$uid);
   $q=$db->prepare('SELECT * FROM usuarios WHERE id=?');$q->execute([$uid]);$u=$q->fetch();
 }
 if(!(int)$u['ativo'])jsonout(['erro'=>'Conta LumiCity desativada'],403);
 session_regenerate_id(true);
 $_SESSION['user']=['id'=>(int)$u['id'],'nome'=>$u['nome'],'email'=>$u['email'],'perfil'=>$u['perfil'],'trocar_senha'=>(bool)$u['trocar_senha']];
 $_SESSION['csrf']=bin2hex(random_bytes(24));
 audit($db,(int)$u['id'],'login_google','usuarios',(string)$u['id']);
 jsonout(['usuario'=>$_SESSION['user'],'csrf'=>$_SESSION['csrf']]);
}
if($action==='setup_status'){ $db=db(); jsonout(['setup_required'=>(int)$db->query('SELECT COUNT(*) FROM usuarios')->fetchColumn()===0]); }
if($action==='setup'&&$method==='POST'){
 $db=db();if((int)$db->query('SELECT COUNT(*) FROM usuarios')->fetchColumn()>0)jsonout(['erro'=>'Configuração já realizada'],403);
 $v=body();if(strlen((string)($v['senha']??''))<10||!filter_var($v['email']??'',FILTER_VALIDATE_EMAIL))jsonout(['erro'=>'Informe e-mail e senha de pelo menos 10 caracteres'],422);
 $id=execid($db,'INSERT INTO usuarios (nome,email,senha_hash,perfil) VALUES (?,?,?,?)',[(string)($v['nome']??'Administrador'),$v['email'],password_hash($v['senha'],PASSWORD_DEFAULT),'administrador']);jsonout(['ok'=>true,'id'=>$id]);
}
if($action==='register_citizen'&&$method==='POST'){
 $v=body();$name=trim((string)($v['nome']??''));$email=trim((string)($v['email']??''));$pass=(string)($v['senha']??'');
 if(mb_strlen($name)<3||mb_strlen($name)>120||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<10)jsonout(['erro'=>'Nome, e-mail válido e senha de 10 caracteres são necessários.'],422);
 $db=db();$id=execid($db,'INSERT INTO usuarios (nome,email,senha_hash,perfil) VALUES (?,?,?,?)',[$name,$email,password_hash($pass,PASSWORD_DEFAULT),'cidadao']);
 audit($db,$id,'cadastro_cidadao','usuarios',(string)$id);jsonout(['ok'=>true]);
}
if($action==='login'&&$method==='POST'){
 $v=body();$s=db()->prepare('SELECT * FROM usuarios WHERE email=?');$s->execute([$v['email']??'']);$u=$s->fetch();if(!$u||!(int)$u['ativo']||!password_verify((string)($v['senha']??''),$u['senha_hash']))jsonout(['erro'=>'Credenciais inválidas'],401);
 session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$u['id'],'nome'=>$u['nome'],'email'=>$u['email'],'perfil'=>$u['perfil'],'trocar_senha'=>(bool)$u['trocar_senha']];$_SESSION['csrf']=bin2hex(random_bytes(24));jsonout(['usuario'=>$_SESSION['user'],'csrf'=>$_SESSION['csrf']]);
}
if($action==='logout'&&$method==='POST'){require_user();csrf_check();session_destroy();jsonout(['ok'=>true]);}
if($action==='me'){jsonout(['usuario'=>$_SESSION['user']??null,'csrf'=>$_SESSION['csrf']??null]);}
if($action==='ingest'&&$method==='POST'){
 $v=body();$required=['schema_version','device_id','timestamp','luminosidade','corrente','tensao','consumo_energia','presenca','estado_luminaria'];foreach($required as $key)if(!array_key_exists($key,$v))jsonout(['erro'=>'Campo ausente: '.$key],422);
 if($v['schema_version']!=='1.0'||!is_string($v['device_id'])||!is_string($v['timestamp'])||!is_bool($v['presenca'])||!in_array($v['estado_luminaria'],['ligada','desligada','falha'],true))jsonout(['erro'=>'Contrato inválido'],422);
 foreach(['luminosidade','corrente','tensao','consumo_energia'] as $f)if(!is_numeric($v[$f])||!is_finite((float)$v[$f])||(float)$v[$f]<0||(float)$v[$f]>1000000)jsonout(['erro'=>'Medida inválida: '.$f],422);
 if(!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/',$v['timestamp']))jsonout(['erro'=>'Timestamp deve conter fuso ISO 8601'],422); try {$t=new DateTimeImmutable($v['timestamp']);} catch(Throwable $e){jsonout(['erro'=>'Timestamp inválido'],422);}
 $s=db()->prepare('SELECT d.id,d.token_hash,d.luminaria_id,l.potencia_nominal_w FROM dispositivos d JOIN luminarias l ON l.id=d.luminaria_id WHERE d.device_id=? AND d.ativo=1');$s->execute([$v['device_id']]);$dev=$s->fetch();
 $token=(string)($_SERVER['HTTP_X_DEVICE_TOKEN']??'');if(!$dev||!$token||!hash_equals($dev['token_hash'],hash('sha256',$token)))jsonout(['erro'=>'Dispositivo não autorizado'],401);
 $db=db();$ts=$t->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.v');
 $s=$db->prepare('INSERT IGNORE INTO medicoes (dispositivo_id,timestamp_medicao,luminosidade,corrente,tensao,consumo_energia,presenca,estado_luminaria,origem) VALUES (?,?,?,?,?,?,?,?,?)');$s->execute([$dev['id'],$ts,$v['luminosidade'],$v['corrente'],$v['tensao'],$v['consumo_energia'],(int)$v['presenca'],$v['estado_luminaria'],'simulada']);
 if(!$s->rowCount())jsonout(['ok'=>true,'duplicada'=>true]);$id=(int)$db->lastInsertId();
 // Motor determinístico inicial de triagem de anomalias; não afirmar uso de aprendizado de máquina.
 $start=microtime(true);$tipo='normal';$score=0.05;$why='Medição dentro das regras básicas de triagem.';
 if($v['estado_luminaria']==='falha'||($v['estado_luminaria']==='ligada'&&(float)$v['corrente']<0.02)){$tipo='possivel_falha';$score=0.90;$why='Estado de falha ou corrente muito baixa quando deveria estar ligada.';}
 elseif($v['estado_luminaria']==='ligada' && (float)$v['consumo_energia'] > 1.5*(float)$dev['potencia_nominal_w']){$tipo='consumo_anormal';$score=0.78;$why='Potência amostrada superior a 150% da potência nominal cadastrada; limiar demonstrativo a calibrar.';}
 $lat=(int)round((microtime(true)-$start)*1000);$qualidade='suficiente';
 $aid=execid($db,'INSERT INTO analises_ia (medicao_id,tipo,score,justificativa,latencia_ms,qualidade) VALUES (?,?,?,?,?,?)',[$id,$tipo,$score,$why,$lat,$qualidade]);
 if($tipo!=='normal')execid($db,'INSERT INTO ocorrencias (luminaria_id,analise_id,titulo,descricao) VALUES (?,?,?,?)',[$dev['luminaria_id'],$aid,$tipo,$why]);
 jsonout(['ok'=>true,'duplicada'=>false,'medicao_id'=>$id,'analise'=>['tipo'=>$tipo,'score'=>$score,'justificativa'=>$why,'metodo'=>'regras_estatisticas_v1']]);
}
$u=require_user();$db=db();
if(($u['trocar_senha']??false) && !in_array($action,['me','change_password','logout','profile'],true))jsonout(['erro'=>'Troca de senha obrigatória antes de utilizar o sistema'],403);
// V4 - fotografias armazenadas fora de htdocs para impedir acesso direto.
function report_photo_dir(): string {return dirname(__DIR__,3).DIRECTORY_SEPARATOR.'lumicity_uploads';}
if($action==='report_photo' && $method==='GET'){
 $id=(int)($_GET['id']??0);$index=(int)($_GET['index']??-1);
 if($id<1||$index<0||$index>2)jsonout(['erro'=>'Imagem inválida'],400);
 $q=$db->prepare('SELECT cidadao_id FROM ocorrencias WHERE id=?');$q->execute([$id]);$owner=$q->fetchColumn();
 if($owner===false)jsonout(['erro'=>'Relato não encontrado'],404);
 if($u['perfil']==='cidadao' && (int)$owner!==(int)$u['id'])jsonout(['erro'=>'Permissão negada'],403);
 $q=$db->prepare('SELECT arquivo,mime FROM ocorrencia_fotos WHERE ocorrencia_id=? ORDER BY id LIMIT 1 OFFSET '.$index);$q->execute([$id]);$photo=$q->fetch();if(!$photo)jsonout(['erro'=>'Foto não encontrada'],404);
 $file=report_photo_dir().DIRECTORY_SEPARATOR.$photo['arquivo'];if(!is_file($file))jsonout(['erro'=>'Arquivo indisponível'],404);
 header('Content-Type: '.$photo['mime']);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Disposition: inline; filename="comprovante-'.$id.'-'.$index.'"');readfile($file);exit;
}
if($action==='citizen_report_photos' && $method==='POST'){
 require_user(['cidadao']);csrf_check();
 $pid=(int)($_POST['poste_id']??0);$desc=trim((string)($_POST['descricao']??''));
 if(mb_strlen($desc)<10||mb_strlen($desc)>1500)jsonout(['erro'=>'Descrição deve ter 10 a 1500 caracteres'],422);
 $files=$_FILES['fotos']??null;
 if(!$files||!isset($files['name'])||!is_array($files['name']))jsonout(['erro'=>'É obrigatório anexar fotografias'],422);
 $count=count($files['name']);if($count<1||$count>3)jsonout(['erro'=>'Anexe entre 1 e 3 fotos'],422);
 $detector=new finfo(FILEINFO_MIME_TYPE);$allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];$validated=[];
 for($i=0;$i<$count;$i++){
  if(($files['error'][$i]??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || ($files['size'][$i]??0)<1 || ($files['size'][$i]??0)>5*1024*1024)jsonout(['erro'=>'Foto inválida ou acima de 5 MB'],422);
  $tmp=$files['tmp_name'][$i];if(!is_uploaded_file($tmp))jsonout(['erro'=>'Arquivo de upload inválido'],422);
  $mime=$detector->file($tmp);if(!isset($allowed[$mime])||getimagesize($tmp)===false)jsonout(['erro'=>'Envie apenas JPG, PNG ou WebP válidos'],422);
  $validated[]=['tmp'=>$tmp,'mime'=>$mime,'ext'=>$allowed[$mime]];
 }
 $q=$db->prepare('SELECT l.id FROM luminarias l JOIN postes p ON p.id=l.poste_id WHERE p.id=? AND p.ativo=1 ORDER BY l.id LIMIT 1');$q->execute([$pid]);$lid=$q->fetchColumn();if(!$lid)jsonout(['erro'=>'Poste sem luminária ativa'],422);
 $dir=report_photo_dir();if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))jsonout(['erro'=>'Não foi possível preparar armazenamento de fotos'],500);
 $saved=[];try{
  $db->beginTransaction();$id=execid($db,'INSERT INTO ocorrencias (luminaria_id,analise_id,titulo,descricao,status,cidadao_id) VALUES (?,NULL,?,?,?,?)',[(int)$lid,'Relato cidadão',$desc,'pendente',$u['id']]);
  foreach($validated as $v){$fname=bin2hex(random_bytes(20)).'.'.$v['ext'];$path=$dir.DIRECTORY_SEPARATOR.$fname;
   if(!move_uploaded_file($v['tmp'],$path))throw new RuntimeException('Falha ao salvar fotografia');$saved[]=$path;
   execid($db,'INSERT INTO ocorrencia_fotos (ocorrencia_id,arquivo,mime) VALUES (?,?,?)',[$id,$fname,$v['mime']]);
  }
  audit($db,$u['id'],'relatar_problema_com_fotos','ocorrencias',(string)$id,$count.' fotografia(s) anexada(s)');$db->commit();jsonout(['ok'=>true,'id'=>$id,'fotos'=>$count]);
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();foreach($saved as $f)@unlink($f);throw $e;}
}
// Fluxo acadêmico: um poste + uma luminária + um dispositivo simulado em uma única transação.
if($action==='create_complete_post'&&$method==='POST'){
 require_user(['administrador','gestor']);csrf_check();$v=body();
 $bairro=trim((string)($v['bairro']??''));$tipo=trim((string)($v['tipo_via']??''));$rua=trim((string)($v['logradouro']??''));$numero=trim((string)($v['numero']??''));$cidade=trim((string)($v['cidade']??''));
 if(!$bairro||mb_strlen($bairro)>100||!in_array($tipo,['Rua','Avenida','Travessa','Praça','Estrada'],true)||mb_strlen($rua)<3||mb_strlen($rua)>130||!preg_match('/^[0-9]{1,6}[A-Za-z]?$/',$numero)||mb_strlen($cidade)<2||mb_strlen($cidade)>80)jsonout(['erro'=>'Preencha bairro, tipo de via, logradouro, número e cidade.'],422);
 $endereco="$tipo $rua, $numero, $cidade";
 // Potência é parâmetro técnico de referência do simulador, não medição nem dado solicitado ao cidadão.
 $categoria=in_array(($v['categoria']??''),['poste_led','luminaria_led','luminaria_convencional'],true)?$v['categoria']:'poste_led';$potencia=reference_watts($categoria);
 $lat=$v['latitude']??null;$lng=$v['longitude']??null;
 if(($lat===null)!==($lng===null)||($lat!==null&&(!is_numeric($lat)||!is_numeric($lng)||abs((float)$lat)>90||abs((float)$lng)>180)))jsonout(['erro'=>'Localização inválida.'],422);
 $token=bin2hex(random_bytes(20));$db->beginTransaction();try{
  $pid=execid($db,'INSERT INTO postes (codigo,endereco,bairro,latitude,longitude) VALUES (?,?,?,?,?)',['TMP-'.substr($token,0,20),$endereco,$bairro,$lat,$lng]);
  $codigo=post_code($bairro,$pid);
  $up=$db->prepare('UPDATE postes SET codigo=? WHERE id=?');$up->execute([$codigo,$pid]);
  $lum='LUM-'.str_pad((string)$pid,4,'0',STR_PAD_LEFT);$dev='IOT-'.str_pad((string)$pid,4,'0',STR_PAD_LEFT);
  $lid=execid($db,'INSERT INTO luminarias (poste_id,codigo,potencia_nominal_w,estado,categoria) VALUES (?,?,?,?,?)',[$pid,$lum,$potencia,'ligada',$categoria]);
  $did=execid($db,'INSERT INTO dispositivos (device_id,luminaria_id,token_hash) VALUES (?,?,?)',[$dev,$lid,hash('sha256',$token)]);
  audit($db,$u['id'],'criar_rede_simulada','postes',(string)$pid,'Conjunto IoT criado para '.$codigo);
  $db->commit();
 }catch(Throwable $e){$db->rollBack();throw $e;}
 jsonout(['ok'=>true,'codigo'=>$codigo,'poste_id'=>$pid,'luminaria_id'=>$lid,'dispositivo_id'=>$did,'device_id'=>$dev,'device_token'=>$token]);
}
// Permite equipar postes cadastrados anteriormente, sem criar duplicatas.
if($action==='equip_post'&&$method==='POST'){
 require_user(['administrador','gestor']);csrf_check();$v=body();$pid=(int)($v['poste_id']??0);ensure_post($db,$pid);
 $categoria=(string)($v['categoria']??'luminaria_led');if(!in_array($categoria,['poste_led','luminaria_led','luminaria_convencional'],true))jsonout(['erro'=>'Categoria inválida'],422);
 $potencia=reference_watts($categoria);$token=bin2hex(random_bytes(20));$uid=strtoupper(bin2hex(random_bytes(4)));
 $lum='LUM-'.str_pad((string)$pid,4,'0',STR_PAD_LEFT).'-'.$uid;
 $dev='IOT-'.str_pad((string)$pid,4,'0',STR_PAD_LEFT).'-'.$uid;
 $db->beginTransaction();try{
  $lid=execid($db,'INSERT INTO luminarias (poste_id,codigo,potencia_nominal_w,estado,categoria) VALUES (?,?,?,?,?)',[$pid,$lum,$potencia,'ligada',$categoria]);
  $did=execid($db,'INSERT INTO dispositivos (device_id,luminaria_id,token_hash) VALUES (?,?,?)',[$dev,$lid,hash('sha256',$token)]);
  audit($db,$u['id'],'equipar_poste','postes',(string)$pid,'Novo equipamento '.$categoria.' com IoT '.$dev);$db->commit();
 }catch(Throwable $e){$db->rollBack();throw $e;}
 jsonout(['ok'=>true,'luminaria_id'=>$lid,'dispositivo_id'=>$did,'device_id'=>$dev,'device_token'=>$token]);
}
if($action==='normalize_post_code'&&$method==='POST'){
 require_user(['administrador','gestor']);csrf_check();$v=body();$pid=(int)($v['id']??0);
 $q=$db->prepare('SELECT codigo,bairro FROM postes WHERE id=?');$q->execute([$pid]);$p=$q->fetch();if(!$p)jsonout(['erro'=>'Poste não encontrado'],404);
 $codigo=post_code($p['bairro'],$pid);
 $q=$db->prepare('UPDATE postes SET codigo=? WHERE id=?');$q->execute([$codigo,$pid]);audit($db,$u['id'],'padronizar_codigo_poste','postes',(string)$pid,$p['codigo'].' → '.$codigo);jsonout(['ok'=>true,'codigo'=>$codigo]);
}
if($action==='update_post_location'&&$method==='POST'){
 require_user(['administrador','gestor']);csrf_check();$v=body();
 $lat=$v['latitude']??null;$lng=$v['longitude']??null;
 if(!is_numeric($lat)||!is_numeric($lng)||abs((float)$lat)>90||abs((float)$lng)>180)jsonout(['erro'=>'Informe coordenadas válidas.'],422);
 $st=$db->prepare('UPDATE postes SET latitude=?,longitude=? WHERE id=?');$st->execute([(float)$lat,(float)$lng,(int)($v['id']??0)]);
 if(!$st->rowCount())jsonout(['erro'=>'Poste não encontrado ou coordenadas não alteradas.'],404);
 audit($db,$u['id'],'atualizar_localizacao','postes',(string)$v['id']);jsonout(['ok'=>true]);
}
// Simulador operado por usuário autenticado. Não usa o token IoT de produção.
// Cada chamada insere medição e análise realmente persistidas, inclusive ocorrências que exigem revisão.
if($action==='simulate'&&$method==='POST'){
 require_user(['administrador','gestor']);csrf_check();$v=body();
 $scenario=(string)($v['cenario']??'normal');if(!in_array($scenario,['normal','consumo','falha'],true))jsonout(['erro'=>'Cenário inválido'],422);
 $all=($v['todos']??false)===true;$max=$all?50:1;
 $sql='SELECT d.id,d.device_id,d.luminaria_id,l.potencia_nominal_w,l.estado FROM dispositivos d JOIN luminarias l ON l.id=d.luminaria_id WHERE d.ativo=1';
 $args=[];if(!$all){$sql.=' AND d.device_id=?';$args[]=(string)($v['device_id']??'');}$sql.=' ORDER BY d.id LIMIT '.$max;
 $st=$db->prepare($sql);$st->execute($args);$devices=$st->fetchAll();if(!$devices)jsonout(['erro'=>'Nenhum dispositivo ativo encontrado'],404);
 $out=[];
 foreach($devices as $dev){
  // Variação controlada em torno da potência nominal (W), com cenários artificialmente rotulados.
  $nom=(float)$dev['potencia_nominal_w'];$voltage=round(218+mt_rand(0,50)/10,2);
  $watts=$scenario==='falha'?round(mt_rand(0,5)/10,2):round($nom*($scenario==='consumo'?(1.8+mt_rand(0,20)/100):(0.92+mt_rand(0,16)/100)),2);
  $amp=round($watts/$voltage,3);$lux=$scenario==='falha'?mt_rand(0,4):mt_rand(72,94);
  $estado=$scenario==='falha'?'falha':'ligada';$start=microtime(true);
  $tipo=$scenario==='falha'?'possivel_falha':($scenario==='consumo'?'consumo_anormal':'normal');
  $score=$scenario==='falha'?0.90:($scenario==='consumo'?0.78:0.05);
  $why=$scenario==='falha'?'Cenário simulado: corrente quase nula e falha de iluminação.':($scenario==='consumo'?'Cenário simulado: potência acima de 150% da nominal.':'Medição simulada dentro dos limites demonstrativos.');
  $db->beginTransaction();try{
   // UTC com microssegundos evita colisões durante simulações consecutivas.
   $ts=gmdate('Y-m-d H:i:s').'.'.sprintf('%03d',mt_rand(0,999));
   $id=execid($db,'INSERT INTO medicoes (dispositivo_id,timestamp_medicao,luminosidade,corrente,tensao,consumo_energia,presenca,estado_luminaria,origem) VALUES (?,?,?,?,?,?,?,?,?)',[$dev['id'],$ts,$lux,$amp,$voltage,$watts,mt_rand(0,1),$estado,'simulada']);
   $lat=max(0,(int)round((microtime(true)-$start)*1000));
   $aid=execid($db,'INSERT INTO analises_ia (medicao_id,tipo,score,justificativa,latencia_ms,qualidade) VALUES (?,?,?,?,?,?)',[$id,$tipo,$score,$why,$lat,'suficiente']);
   if($tipo!=='normal')execid($db,'INSERT INTO ocorrencias (luminaria_id,analise_id,titulo,descricao) VALUES (?,?,?,?)',[$dev['luminaria_id'],$aid,$tipo,$why]);
   $db->commit();
  }catch(Throwable $e){$db->rollBack();throw $e;}
  $out[]=['device_id'=>$dev['device_id'],'medicao_id'=>$id,'potencia_w'=>$watts,'estado'=>$estado,'analise'=>$tipo];
 }
 audit($db,$u['id'],'simulacao_iot','medicoes','',count($out).' medições; cenário '.$scenario);
 jsonout(['ok'=>true,'geradas'=>count($out),'medicoes'=>$out,'aviso'=>'Amostras simuladas; análise por regras, não aprendizado de máquina.']);
}

if($action==='search_posts'){
 $query=trim((string)($_GET['q']??''));$bairro=trim((string)($_GET['bairro']??''));
 if(mb_strlen($query)>100||mb_strlen($bairro)>100)jsonout(['erro'=>'Pesquisa muito longa'],422);
 $sql='SELECT id,codigo,endereco,bairro,latitude,longitude FROM postes WHERE ativo=1';$args=[];
 if($bairro!==''){$sql.=' AND bairro LIKE ?';$args[]='%'.$bairro.'%';}
 if($query!==''){$sql.=' AND (codigo LIKE ? OR endereco LIKE ? OR bairro LIKE ?)';$like='%'.$query.'%';array_push($args,$like,$like,$like);}
 $sql.=' ORDER BY bairro,codigo LIMIT 60';$q=$db->prepare($sql);$q->execute($args);jsonout(['postes'=>$q->fetchAll()]);
}
if($action==='list_neighborhoods'){$q=$db->query('SELECT DISTINCT bairro FROM postes WHERE ativo=1 ORDER BY bairro LIMIT 500');jsonout(['bairros'=>$q->fetchAll(PDO::FETCH_COLUMN)]);}
if($action==='map_posts'){$q=$db->query('SELECT id,codigo,endereco,bairro,latitude,longitude FROM postes WHERE ativo=1 ORDER BY id DESC LIMIT 2000');jsonout(['postes'=>$q->fetchAll(),'limite'=>2000]);}
if($action==='post_details'){
 $pid=(int)($_GET['id']??0);$q=$db->prepare('SELECT * FROM postes WHERE id=? AND ativo=1');$q->execute([$pid]);$post=$q->fetch();if(!$post)jsonout(['erro'=>'Poste não encontrado'],404);
 $q=$db->prepare('SELECT l.id AS luminaria_id,l.codigo AS luminaria,l.categoria,l.potencia_nominal_w,l.estado,d.id AS dispositivo_id,d.device_id FROM luminarias l LEFT JOIN dispositivos d ON d.luminaria_id=l.id WHERE l.poste_id=?');$q->execute([$pid]);$equip=$q->fetchAll();
 if($u['perfil']==='cidadao'){jsonout(['poste'=>$post,'equipamentos'=>array_map(fn($e)=>['luminaria'=>$e['luminaria'],'device_id'=>$e['device_id']],$equip),'medicoes'=>[]]);}
 $q=$db->prepare('SELECT m.id,m.timestamp_medicao,m.luminosidade,m.corrente,m.tensao,m.consumo_energia,m.presenca,m.estado_luminaria,d.device_id,a.tipo AS analise_tipo,a.score,a.justificativa FROM medicoes m JOIN dispositivos d ON d.id=m.dispositivo_id JOIN luminarias l ON l.id=d.luminaria_id LEFT JOIN analises_ia a ON a.medicao_id=m.id WHERE l.poste_id=? ORDER BY m.id DESC LIMIT 30');$q->execute([$pid]);
 jsonout(['poste'=>$post,'equipamentos'=>$equip,'medicoes'=>$q->fetchAll()]);
}
if($action==='citizen_report'&&$method==='POST'){
 require_user(['cidadao']);csrf_check();$v=body();$pid=(int)($v['poste_id']??0);$descricao=trim((string)($v['descricao']??''));
 if(mb_strlen($descricao)<10||mb_strlen($descricao)>1500)jsonout(['erro'=>'Descreva o problema com 10 a 1500 caracteres.'],422);
 $q=$db->prepare('SELECT l.id FROM luminarias l WHERE l.poste_id=? ORDER BY l.id LIMIT 1');$q->execute([$pid]);$lid=$q->fetchColumn();if(!$lid)jsonout(['erro'=>'Este poste ainda não possui luminária vinculada.'],422);
 $id=execid($db,'INSERT INTO ocorrencias (luminaria_id,analise_id,titulo,descricao,status,cidadao_id) VALUES (?,NULL,?,?,?,?)',[(int)$lid,'Relato cidadão', $descricao,'pendente',$u['id']]);
 audit($db,$u['id'],'relatar_problema','ocorrencias',(string)$id,'Relato informado por cidadão; depende de validação');jsonout(['ok'=>true,'id'=>$id]);
}
if($action==='users'){
 require_user(['administrador']);$rows=$db->query('SELECT id,nome,email,perfil,ativo,trocar_senha,criado_em FROM usuarios ORDER BY id DESC')->fetchAll();jsonout(['usuarios'=>$rows]);
}
if($action==='users_create'&&$method==='POST'){
 require_user(['administrador']);csrf_check();$v=body();
 if(!filter_var($v['email']??'',FILTER_VALIDATE_EMAIL)||strlen((string)($v['senha']??''))<10||!in_array($v['perfil']??'', ['administrador','gestor','manutencao','cidadao'],true)||!trim((string)($v['nome']??'')))jsonout(['erro'=>'Confira os dados do usuário e a senha (mínimo 10 caracteres).'],422);
 $id=execid($db,'INSERT INTO usuarios (nome,email,senha_hash,perfil,trocar_senha) VALUES (?,?,?,?,1)',[trim($v['nome']),$v['email'],password_hash($v['senha'],PASSWORD_DEFAULT),$v['perfil']]);audit($db,$u['id'],'criar_usuario','usuarios',(string)$id);jsonout(['ok'=>true,'id'=>$id]);
}
if($action==='maintenance_status'&&$method==='POST'){
 require_user(['administrador','gestor','manutencao']);csrf_check();$v=body();$status=$v['status']??'';
 if(!in_array($status,['em_andamento','concluida'],true))jsonout(['erro'=>'Status inválido'],422);
 $before=$status==='em_andamento'?'aberta':'em_andamento';
 $s=$db->prepare('UPDATE manutencoes SET status=?,concluida_em=IF(?=\'concluida\',NOW(),concluida_em) WHERE id=? AND status=?');$s->execute([$status,$status,$v['id']??0,$before]);
 if(!$s->rowCount())jsonout(['erro'=>'Transição não permitida'],409);
 if($status==='concluida'){$s=$db->prepare('UPDATE ocorrencias SET status=\'resolvida\',ultima_movimentacao_em=NOW() WHERE id=(SELECT ocorrencia_id FROM manutencoes WHERE id=?)');$s->execute([$v['id']]);}else{$db->prepare('UPDATE ocorrencias SET ultima_movimentacao_em=NOW() WHERE id=(SELECT ocorrencia_id FROM manutencoes WHERE id=?)')->execute([$v['id']]);}
 audit($db,$u['id'],'atualizar_manutencao','manutencoes',(string)$v['id'],$status);jsonout(['ok'=>true]);
}
if($action==='dashboard'){require_user(['administrador','gestor','manutencao']);
 $counts=[];foreach(['postes','luminarias','dispositivos','medicoes','ocorrencias','manutencoes'] as $tb)$counts[$tb]=(int)$db->query("SELECT COUNT(*) FROM $tb".($tb==='postes'?' WHERE ativo=1':''))->fetchColumn();
 $counts['pendentes']=(int)$db->query("SELECT COUNT(*) FROM ocorrencias WHERE status='pendente'")->fetchColumn();
 $med=$db->query('SELECT m.*,d.device_id,l.codigo AS luminaria,p.bairro FROM medicoes m JOIN dispositivos d ON d.id=m.dispositivo_id JOIN luminarias l ON l.id=d.luminaria_id JOIN postes p ON p.id=l.poste_id ORDER BY m.id DESC LIMIT 30')->fetchAll();
 $alerts=$db->query("SELECT o.id,o.ultimo_alerta_em,p.codigo FROM ocorrencias o JOIN luminarias l ON l.id=o.luminaria_id JOIN postes p ON p.id=l.poste_id WHERE o.ultimo_alerta_em IS NOT NULL AND o.status NOT IN ('resolvida','descartada') ORDER BY o.ultimo_alerta_em DESC LIMIT 15")->fetchAll();
 $bairro=$db->query('SELECT p.bairro,COUNT(*) quantidade FROM ocorrencias o JOIN luminarias l ON l.id=o.luminaria_id JOIN postes p ON p.id=l.poste_id GROUP BY p.bairro ORDER BY quantidade DESC')->fetchAll();jsonout(['contagens'=>$counts,'medicoes'=>$med,'falhas_bairro'=>$bairro,'alertas_cidadaos'=>$alerts]);
}
if($action==='list'){ 
 $allowed=['postes','luminarias','dispositivos','medicoes','ocorrencias','manutencoes','analises_ia','auditoria'];$tb=$_GET['table']??'';if(!in_array($tb,$allowed,true))jsonout(['erro'=>'Tabela inválida'],400);
 if($u['perfil']==='cidadao'&&$tb!=='postes')jsonout(['erro'=>'Permissão negada'],403);
 if($tb==='auditoria'&&$u['perfil']!=='administrador')jsonout(['erro'=>'Permissão negada'],403);
 $where=$tb==='postes'?' WHERE ativo=1':'';
 if($tb==='ocorrencias'){$rows=$db->query('SELECT o.*,p.codigo AS poste_codigo,p.bairro,(SELECT COUNT(*) FROM ocorrencia_fotos f WHERE f.ocorrencia_id=o.id) AS fotos_total FROM ocorrencias o JOIN luminarias l ON l.id=o.luminaria_id JOIN postes p ON p.id=l.poste_id ORDER BY o.id DESC LIMIT 250')->fetchAll();}
 else{$rows=$db->query("SELECT * FROM $tb$where ORDER BY id DESC LIMIT 250")->fetchAll();}if($tb==='dispositivos')foreach($rows as &$r)unset($r['token_hash']);jsonout(['dados'=>$rows]);
}
if($action==='create'&&$method==='POST'){
 require_user(['administrador','gestor']);csrf_check();$v=body();$tb=(string)($v['table']??'');
 $maps=['postes'=>['codigo','endereco','bairro','latitude','longitude'],'luminarias'=>['poste_id','codigo','potencia_nominal_w','estado'],'dispositivos'=>['device_id','luminaria_id']];if(!isset($maps[$tb]))jsonout(['erro'=>'Entidade inválida'],400);
 $cols=$maps[$tb];$vals=[];foreach($cols as $c)$vals[]=$v[$c]??null;
 if($tb==='dispositivos'){$token=bin2hex(random_bytes(20));$cols[]='token_hash';$vals[]=hash('sha256',$token);}
 $sql='INSERT INTO '.$tb.' ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')';$id=execid($db,$sql,$vals);audit($db,$u['id'],'criar',$tb,(string)$id);jsonout(['ok'=>true,'id'=>$id,'device_token'=>$token??null]);
}
if($action==='review'&&$method==='POST'){
 require_user(['administrador','gestor','manutencao']);csrf_check();$v=body();if(!in_array($v['status']??'', ['confirmada','descartada'],true))jsonout(['erro'=>'Status inválido'],422);
 $s=$db->prepare("UPDATE ocorrencias SET status=?,revisado_por=?,revisado_em=NOW(),ultima_movimentacao_em=NOW() WHERE id=? AND status='pendente'");$s->execute([$v['status'],$u['id'],$v['id']??0]);if(!$s->rowCount())jsonout(['erro'=>'Ocorrência indisponível para revisão'],409);audit($db,$u['id'],'validar_ocorrencia','ocorrencias',(string)$v['id'],$v['status']);jsonout(['ok'=>true]);
}
if($action==='maintenance'&&$method==='POST'){
 require_user(['administrador','gestor','manutencao']);csrf_check();$v=body();$s=$db->prepare("SELECT COUNT(*) FROM ocorrencias WHERE id=? AND status='confirmada'");$s->execute([$v['ocorrencia_id']??0]);if(!(int)$s->fetchColumn())jsonout(['erro'=>'É preciso confirmar a ocorrência antes de abrir a manutenção'],422);
 $id=execid($db,'INSERT INTO manutencoes (ocorrencia_id,responsavel_id,descricao) VALUES (?,?,?)',[$v['ocorrencia_id'],$u['id'],(string)($v['descricao']??'Verificar luminária')]);$db->prepare('UPDATE ocorrencias SET ultima_movimentacao_em=NOW() WHERE id=?')->execute([$v['ocorrencia_id']]);audit($db,$u['id'],'abrir_manutencao','manutencoes',(string)$id);jsonout(['ok'=>true,'id'=>$id]);
}

// V3: comandos administrativos, registro de cidadão, pesquisa e geolocalização.
if($action==='post_update'&&$method==='POST'){
 require_user(['administrador']);csrf_check();$v=body();$id=(int)($v['id']??0);$old=ensure_post($db,$id);
 $bairro=trim((string)($v['bairro']??$old['bairro']));$end=trim((string)($v['endereco']??$old['endereco']));
 if(mb_strlen($bairro)<2||mb_strlen($bairro)>100||mb_strlen($end)<8||mb_strlen($end)>220)jsonout(['erro'=>'Bairro ou endereço inválido'],422);
 $lat=$v['latitude']??null;$lng=$v['longitude']??null;
 if(($lat===null)!==($lng===null)||($lat!==null&&(!is_numeric($lat)||!is_numeric($lng)||abs((float)$lat)>90||abs((float)$lng)>180)))jsonout(['erro'=>'Coordenadas inválidas'],422);
 $code=post_code($bairro,$id);$q=$db->prepare('UPDATE postes SET codigo=?,bairro=?,endereco=?,latitude=?,longitude=? WHERE id=?');$q->execute([$code,$bairro,$end,$lat,$lng,$id]);
 audit($db,$u['id'],'editar_poste','postes',(string)$id,$old['codigo'].' → '.$code);jsonout(['ok'=>true,'codigo'=>$code]);
}
if($action==='post_archive'&&$method==='POST'){
 require_user(['administrador']);csrf_check();$id=(int)(body()['id']??0);ensure_post($db,$id);
 $db->beginTransaction();try{$db->prepare('UPDATE postes SET ativo=0 WHERE id=?')->execute([$id]);
 $db->prepare('UPDATE dispositivos d JOIN luminarias l ON l.id=d.luminaria_id SET d.ativo=0 WHERE l.poste_id=?')->execute([$id]);
 audit($db,$u['id'],'arquivar_poste','postes',(string)$id,'Exclusão lógica: mantém medições, relatos e auditoria');$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}jsonout(['ok'=>true]);
}
if($action==='users_update'&&$method==='POST'){
 require_user(['administrador']);csrf_check();$v=body();$id=(int)($v['id']??0);$nome=trim((string)($v['nome']??''));$email=trim((string)($v['email']??''));$perfil=(string)($v['perfil']??'');
 if(!$id||mb_strlen($nome)<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($perfil,['administrador','gestor','manutencao','cidadao'],true))jsonout(['erro'=>'Dados inválidos'],422);
 if($id===$u['id']&&$perfil!=='administrador')jsonout(['erro'=>'Não remova seu próprio acesso administrativo'],409);
 $q=$db->prepare('UPDATE usuarios SET nome=?,email=?,perfil=? WHERE id=? AND ativo=1');$q->execute([$nome,$email,$perfil,$id]);
 audit($db,$u['id'],'editar_usuario','usuarios',(string)$id);jsonout(['ok'=>true]);
}
if($action==='users_disable'&&$method==='POST'){
 require_user(['administrador']);csrf_check();$id=(int)(body()['id']??0);
 if($id===$u['id'])jsonout(['erro'=>'Não é possível desativar a própria conta'],409);
 $db->prepare('UPDATE usuarios SET ativo=0 WHERE id=?')->execute([$id]);audit($db,$u['id'],'desativar_usuario','usuarios',(string)$id);jsonout(['ok'=>true]);
}
if($action==='users_reset_password'&&$method==='POST'){
 require_user(['administrador']);csrf_check();$v=body();$id=(int)($v['id']??0);$senha=(string)($v['senha']??'');
 if(strlen($senha)<10)jsonout(['erro'=>'Senha provisória deve ter ao menos 10 caracteres'],422);
 $db->prepare('UPDATE usuarios SET senha_hash=?,trocar_senha=1 WHERE id=? AND ativo=1')->execute([password_hash($senha,PASSWORD_DEFAULT),$id]);
 audit($db,$u['id'],'resetar_senha','usuarios',(string)$id);jsonout(['ok'=>true]);
}
if($action==='change_password'&&$method==='POST'){
 csrf_check();$v=body();$new=(string)($v['nova']??'');$old=(string)($v['atual']??'');
 if(strlen($new)<10)jsonout(['erro'=>'Nova senha deve ter pelo menos 10 caracteres'],422);
 $q=$db->prepare('SELECT senha_hash FROM usuarios WHERE id=?');$q->execute([$u['id']]);$hash=$q->fetchColumn();
 if(!password_verify($old,(string)$hash))jsonout(['erro'=>'Senha atual incorreta'],401);
 $db->prepare('UPDATE usuarios SET senha_hash=?,trocar_senha=0 WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$u['id']]);
 $_SESSION['user']['trocar_senha']=false;audit($db,$u['id'],'trocar_senha','usuarios',(string)$u['id']);jsonout(['ok'=>true]);
}
// V5 - fotografia de perfil com validação de conteúdo e armazenamento privado.
function avatar_folder(): string {return dirname(__DIR__,3).DIRECTORY_SEPARATOR.'lumicity_avatars';}
if($action==='avatar_view'&&$method==='GET'){
 $q=$db->prepare('SELECT avatar_file FROM usuarios WHERE id=?');$q->execute([$u['id']]);$name=$q->fetchColumn();
 if(!$name||!preg_match('/^[a-f0-9]{40}\.(jpg|png|webp)$/',$name)) {http_response_code(404);exit;}
 $path=avatar_folder().DIRECTORY_SEPARATOR.$name;if(!is_file($path)){http_response_code(404);exit;}
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(404);exit;}
 header('Content-Type: '.$mime);header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');readfile($path);exit;
}
if($action==='avatar_upload'&&$method==='POST'){
 csrf_check();$f=$_FILES['foto']??null;
 if(!$f||!isset($f['tmp_name'])||is_array($f['tmp_name'])||$f['error']!==UPLOAD_ERR_OK||$f['size']<1||$f['size']>2*1024*1024||!is_uploaded_file($f['tmp_name']))jsonout(['erro'=>'Foto inválida ou maior que 2 MB'],422);
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];if(!isset($allowed[$mime])||getimagesize($f['tmp_name'])===false)jsonout(['erro'=>'Envie uma imagem JPG, PNG ou WebP válida'],422);
 $dir=avatar_folder();if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))jsonout(['erro'=>'Falha ao preparar diretório de imagens'],500);
 $name=bin2hex(random_bytes(20)).'.'.$allowed[$mime];if(!move_uploaded_file($f['tmp_name'],$dir.DIRECTORY_SEPARATOR.$name))jsonout(['erro'=>'Não foi possível salvar foto'],500);
 $q=$db->prepare('SELECT avatar_file FROM usuarios WHERE id=?');$q->execute([$u['id']]);$old=$q->fetchColumn();
 $db->prepare('UPDATE usuarios SET avatar_file=? WHERE id=?')->execute([$name,$u['id']]);if($old && preg_match('/^[a-f0-9]{40}\.(jpg|png|webp)$/',$old))@unlink($dir.DIRECTORY_SEPARATOR.$old);
 audit($db,$u['id'],'foto_perfil','usuarios',(string)$u['id']);jsonout(['ok'=>true]);
}
if($action==='account_deactivate'&&$method==='POST'){
 csrf_check();$v=body();if(($v['confirmacao']??'')!=='DESATIVAR')jsonout(['erro'=>'Digite DESATIVAR para confirmar'],422);
 $q=$db->prepare('SELECT senha_hash FROM usuarios WHERE id=? AND ativo=1');$q->execute([$u['id']]);$hash=$q->fetchColumn();if(!$hash||!password_verify((string)($v['senha']??''),(string)$hash))jsonout(['erro'=>'Senha incorreta'],401);
 // Impedir que a única conta administrativa ativa seja desativada.
 if($u['perfil']==='administrador'){ $count=(int)$db->query("SELECT COUNT(*) FROM usuarios WHERE perfil='administrador' AND ativo=1")->fetchColumn();if($count<=1)jsonout(['erro'=>'Cadastre outro administrador ativo antes de desativar a última conta administrativa'],409);}
 $db->prepare('UPDATE usuarios SET ativo=0 WHERE id=?')->execute([$u['id']]);audit($db,$u['id'],'desativar_propria_conta','usuarios',(string)$u['id']);session_destroy();jsonout(['ok'=>true]);
}
if($action==='profile'&&$method==='POST'){
 csrf_check();$v=body();$nome=trim((string)($v['nome']??''));$email=trim((string)($v['email']??''));
 if(mb_strlen($nome)<2||!filter_var($email,FILTER_VALIDATE_EMAIL))jsonout(['erro'=>'Nome ou e-mail inválido'],422);
 $db->prepare('UPDATE usuarios SET nome=?,email=? WHERE id=?')->execute([$nome,$email,$u['id']]);$_SESSION['user']['nome']=$nome;$_SESSION['user']['email']=$email;
 audit($db,$u['id'],'editar_perfil','usuarios',(string)$u['id']);jsonout(['ok'=>true,'usuario'=>$_SESSION['user']]);
}
if($action==='my_reports'){
 require_user(['cidadao']);$q=$db->prepare("SELECT o.id,o.titulo,o.descricao,o.status,o.criado_em,o.ultimo_alerta_em,o.ultima_movimentacao_em,p.codigo,p.bairro,p.endereco,m.status AS manutencao_status,(SELECT COUNT(*) FROM ocorrencia_fotos f WHERE f.ocorrencia_id=o.id) AS fotos_total FROM ocorrencias o JOIN luminarias l ON l.id=o.luminaria_id JOIN postes p ON p.id=l.poste_id LEFT JOIN manutencoes m ON m.ocorrencia_id=o.id WHERE o.cidadao_id=? ORDER BY o.id DESC");$q->execute([$u['id']]);jsonout(['relatos'=>$q->fetchAll()]);
}
if($action==='alert_report'&&$method==='POST'){
 require_user(['cidadao']);csrf_check();$id=(int)(body()['id']??0);
 $q=$db->prepare('SELECT id,status,criado_em,ultimo_alerta_em,ultima_movimentacao_em FROM ocorrencias WHERE id=? AND cidadao_id=?');$q->execute([$id,$u['id']]);$o=$q->fetch();if(!$o)jsonout(['erro'=>'Relato não encontrado'],404);
 if(in_array($o['status'],['resolvida','descartada'],true))jsonout(['erro'=>'Relato já encerrado'],409);
 if(strtotime($o['ultima_movimentacao_em']??$o['criado_em'])>time()-7*86400)jsonout(['erro'=>'O alerta fica disponível 7 dias após o relato'],409);
 if($o['ultimo_alerta_em']&&strtotime($o['ultimo_alerta_em'])>time()-7*86400)jsonout(['erro'=>'Novo alerta disponível 7 dias após o anterior'],409);
 $db->prepare('UPDATE ocorrencias SET ultimo_alerta_em=NOW() WHERE id=?')->execute([$id]);
 audit($db,$u['id'],'alerta_relato','ocorrencias',(string)$id,'Cidadão solicitou reavaliação');jsonout(['ok'=>true]);
}

jsonout(['erro'=>'Rota não encontrada'],404);
} catch(PDOException $e){error_log($e->getMessage());jsonout(['erro'=>'Erro no banco. Confira a configuração e os dados enviados.'],500);}catch(Throwable $e){error_log($e->getMessage());jsonout(['erro'=>'Falha interna de processamento'],500);}
