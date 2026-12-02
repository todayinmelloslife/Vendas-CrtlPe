<?php
declare(strict_types=1);
const CEP_ORIGEM='80740560';
const SERVICOS='1,2,17';
const EMBALAGEM_G=150;
const PADRAO=['l'=>15,'a'=>10,'c'=>8,'g'=>100];

function cfg(): array { static $c; $f=dirname(__DIR__).'/ctrlpe-config.php'; return $c??=(is_file($f)?require $f:[]); }
function sai(array $d,int $code=200): never { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($d,JSON_UNESCAPED_UNICODE); exit; }
function so_digitos(string $s): string { return preg_replace('/\D/','',$s); }

function catalogo(): array {
  $cache=sys_get_temp_dir().'/ctrlpe-catalogo.json';
  if (is_file($cache)&&time()-filemtime($cache)<60) return json_decode((string)file_get_contents($cache),true)?:[];
  $url=cfg()['catalogo_url']??'';
  $j=$url?@file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>5]])):@file_get_contents(__DIR__.'/produtos-exemplo.json');
  $d=$j?json_decode($j,true):null;
  if (!is_array($d)) return is_file($cache)?(json_decode((string)file_get_contents($cache),true)?:[]):[];
  $m=[]; foreach ($d as $p) if (isset($p['id'])) $m[$p['id']]=$p;
  @file_put_contents($cache,json_encode($m),LOCK_EX);
  return $m;
}
function medidas(array $p): array {
  preg_match_all('/\d+(?:[.,]\d+)?/',(string)($p['dimensoes']??''),$x);
  $n=array_map(fn($v)=>(float)str_replace(',','.',$v),$x[0]); rsort($n);
  [$c,$l,$a]=count($n)>=3?$n:[PADRAO['c'],PADRAO['l'],PADRAO['a']];
  $g=(float)($p['peso']??0)?:PADRAO['g'];
  return ['c'=>max(16,ceil($c)+2),'l'=>max(11,ceil($l)+2),'a'=>max(2,ceil($a)+2),'g'=>$g];
}
function limite_ip(): void {
  $f=sys_get_temp_dir().'/ctrlpe-frete-'.md5($_SERVER['REMOTE_ADDR']??'?');
  $t=array_filter(is_file($f)?(json_decode((string)file_get_contents($f),true)?:[]):[],fn($x)=>$x>time()-60);
  if (count($t)>=30) sai(['erro'=>'Muitas consultas. Espera um minutinho.'],429);
  $t[]=time(); @file_put_contents($f,json_encode(array_values($t)),LOCK_EX);
}

function cotar(string $cep,array $itens): array {
  $cat=catalogo(); $prods=[]; $sob=false;
  foreach ($itens as $i) {
    $p=$cat[(string)($i['id']??'')]??null; $q=(int)($i['q']??0);
    if (!$p||$q<1||$q>50) continue;
    $m=medidas($p); $sob=$sob||empty($p['pronto']);
    $prods[]=['id'=>$p['id'],'width'=>$m['l'],'height'=>$m['a'],'length'=>$m['c'],'weight'=>round(($m['g']+EMBALAGEM_G/max(1,count($itens)))/1000,3),'insurance_value'=>(float)($p['preco']??0),'quantity'=>$q];
  }
  if (!$prods) return ['erro'=>'Carrinho vazio.'];
  $tok=cfg()['melhorenvio_token']??''; if (!$tok) return ['erro'=>'Frete indisponível no momento.'];
  $base=(cfg()['melhorenvio_sandbox']??false)?'https://sandbox.melhorenvio.com.br':'https://www.melhorenvio.com.br';
  $ch=curl_init("$base/api/v2/me/shipment/calculate");
  curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json',"Authorization: Bearer $tok",'User-Agent: ctrlpe-loja ('.(cfg()['contato']??'contato@ctrlpe.com.br').')'],
    CURLOPT_POSTFIELDS=>json_encode(['from'=>['postal_code'=>CEP_ORIGEM],'to'=>['postal_code'=>$cep],'products'=>$prods,'options'=>['receipt'=>false,'own_hand'=>false],'services'=>SERVICOS])]);
  $r=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
  $d=$r?json_decode($r,true):null;
  if ($code!==200||!is_array($d)) { error_log("[frete] $code ".substr((string)$r,0,300)); return ['erro'=>'Não consegui calcular o frete agora. Tenta de novo.']; }
  $prod=$sob?(int)(cfg()['dias_producao']??5):(int)(cfg()['dias_pronta']??2);
  $op=[];
  foreach ($d as $s) {
    if (!empty($s['error'])||!isset($s['custom_price'])) continue;
    $dias=(int)($s['custom_delivery_time']??$s['delivery_time']??0);
    $op[]=['id'=>(int)$s['id'],'nome'=>trim(($s['company']['name']??'').' '.($s['name']??'')),'preco'=>round((float)$s['custom_price'],2),'dias_envio'=>$dias,'dias_total'=>$dias+$prod];
  }
  usort($op,fn($a,$b)=>$a['preco']<=>$b['preco']);
  return $op?['opcoes'=>$op,'producao'=>$prod]:['erro'=>'Nenhum frete disponível para esse CEP.'];
}

if (PHP_SAPI==='cli') { $o=cotar(so_digitos($argv[1]??''),json_decode($argv[2]??'[]',true)?:[]); echo json_encode($o,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),"\n"; exit; }
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD']!=='POST') sai(['erro'=>'método'],405);
$o=$_SERVER['HTTP_ORIGIN']??''; if ($o&&strcasecmp((string)parse_url($o,PHP_URL_HOST),explode(':',$_SERVER['HTTP_HOST']??'')[0])!==0) sai(['erro'=>'origem'],403);
limite_ip();
$in=json_decode((string)file_get_contents('php://input',false,null,0,20000),true);
$cep=so_digitos((string)($in['cep']??''));
if (strlen($cep)!==8) sai(['erro'=>'CEP precisa ter 8 números.'],400);
if (!is_array($in['itens']??null)||count($in['itens'])>50) sai(['erro'=>'Carrinho inválido.'],400);
$r=cotar($cep,$in['itens']);
sai($r,isset($r['erro'])?422:200);
