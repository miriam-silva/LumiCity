<?php
declare(strict_types=1);
session_start();

$configPath = dirname(__DIR__, 2) . '/lumicity-private/config.php';
if (!is_file($configPath)) {
    throw new RuntimeException('Arquivo de configuração privada não encontrado.');
}
$config = require $configPath;
if (!is_array($config)) {
    throw new RuntimeException('Configuração privada inválida.');
}
foreach ($config as $key => $value) {
    if (!is_string($key) || !is_string($value)) {
        throw new RuntimeException('Formato de configuração inválido.');
    }
    putenv($key . '=' . $value);
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
function envv(string $key, string $default=''): string { return (string)(getenv($key) ?: $default); }
function db(): PDO {
  static $pdo;
  if ($pdo) return $pdo;
  $host=envv('DB_HOST'); $name=envv('DB_NAME','lumicity'); $port=envv('DB_PORT','3306');
  if (!$host) throw new RuntimeException('Banco de dados não configurado. Informe DB_HOST e demais variáveis.');
  $pdo=new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", envv('DB_USER'),envv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
  return $pdo;
}
function jsonout(array $data,int $status=200): never { http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit; }
function body(): array { $d=json_decode(file_get_contents('php://input'),true); if(!is_array($d)) jsonout(['erro'=>'JSON inválido'],400); return $d; }
function require_user(array $roles=[]): array { if (empty($_SESSION['user'])) jsonout(['erro'=>'Autenticação necessária'],401); $u=$_SESSION['user']; $check=db()->prepare('SELECT ativo,perfil,trocar_senha FROM usuarios WHERE id=?');$check->execute([$u['id']]);$stored=$check->fetch();if(!$stored||!(int)$stored['ativo']){session_unset();jsonout(['erro'=>'Conta desativada ou sessão inválida'],401);} $u['perfil']=$stored['perfil'];$u['trocar_senha']=(bool)$stored['trocar_senha'];$_SESSION['user']['perfil']=$u['perfil'];$_SESSION['user']['trocar_senha']=$u['trocar_senha']; if($roles && !in_array($u['perfil'],$roles,true)) jsonout(['erro'=>'Permissão negada'],403);return $u; }
function csrf_check(): void { if(!hash_equals((string)($_SESSION['csrf']??''),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))) jsonout(['erro'=>'Token CSRF inválido'],403); }
function audit(PDO $db,?int $uid,string $acao,string $entidade='',string $id='',string $detalhes=''): void {$s=$db->prepare('INSERT INTO auditoria (usuario_id,acao,entidade,entidade_id,detalhes) VALUES (?,?,?,?,?)');$s->execute([$uid,$acao,$entidade,$id,$detalhes]);}
function execid(PDO $db,string $sql,array $values): int {$s=$db->prepare($sql);$s->execute($values);return (int)$db->lastInsertId();}