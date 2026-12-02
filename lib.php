<?php
declare(strict_types=1);
ini_set('display_errors','0'); ini_set('log_errors','1'); error_reporting(E_ALL);
date_default_timezone_set('America/Sao_Paulo');
const CEP_ORIGEM='80740560';
const SERVICOS='1,2,17';
const EMBALAGEM_G=150;
const MEDIDA_PADRAO=['c'=>15,'l'=>10,'a'=>8,'g'=>100];
const CAT_TXT=['decoracao'=>['decoração de quarto','prateleiras, quadros e enfeites 3D'],'organizacao'=>['organização','organizadores impressos em 3D'],'acessorios'=>['chaveiros e acessórios','chaveiros 3D úteis e fofos'],'luminarias'=>['luminárias','luminárias 3D com luz quentinha'],'setup'=>['mesa e setup','suportes e keycaps impressos em 3D'],'beleza'=>['beleza','organizadores 3D pra maquiagem'],'games'=>['games','acessórios gamer impressos em 3D']];

function dados_dir(): string { $d=dirname(__DIR__).'/ctrlpe-dados'; if (!is_dir($d)) @mkdir($d,0750,true); return $d; }
function cfg_arq(): string { return dirname(__DIR__).'/ctrlpe-config.php'; }
function instalado(): bool { return is_file(cfg_arq()); }
function cfg(?string $k=null,$padrao=null) { static $c; $c??=(instalado()?(require cfg_arq()):[]); return $k===null?$c:($c[$k]??$padrao); }
function e($v): string { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function brl(float $v): string { return 'R$ '.number_format($v,2,',','.'); }
function so_dig(string $s): string { return preg_replace('/\D/','',$s); }
function txt($v,int $max=120,bool $linhas=false): string { return mb_substr(trim(preg_replace($linhas?'/[\x00-\x09\x0B-\x1F\x7F<>]/u':'/[\x00-\x1F\x7F<>]/u','',(string)$v)),0,$max); }
function slug(string $s): string { $s=mb_strtolower(trim($s)); $s=strtr($s,['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','ê'=>'e','è'=>'e','í'=>'i','ì'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ò'=>'o','ú'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n']); return trim(preg_replace('/[^a-z0-9]+/','-',$s),'-')?:'item'; }
function base_url(): string { $u=rtrim((string)cfg('site_url',''),'/'); return $u!==''?$u:'https://'.preg_replace('/[^A-Za-z0-9.\-:]/','',$_SERVER['HTTP_HOST']??'localhost'); }
function whats(): string { return so_dig((string)cfg('whatsapp','5541992151906')); }
function whats_txt(): string { $w=whats(); return strlen($w)===13?'('.substr($w,2,2).') '.substr($w,4,5).'-'.substr($w,9):$w; }
function pix_pct(): float { return max(0,min(30,(float)cfg('pix_desconto',5))); }

function db(): PDO {
  static $p;
  if ($p) return $p;
  $p=new PDO('sqlite:'.dados_dir().'/loja.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $p->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON');
  if ((int)$p->query('PRAGMA user_version')->fetchColumn()<1) {
    $p->exec("CREATE TABLE IF NOT EXISTS pedidos (ref TEXT PRIMARY KEY, criado INTEGER NOT NULL, atualizado INTEGER NOT NULL, status TEXT NOT NULL, mp_id TEXT, forma TEXT, total REAL NOT NULL, dados TEXT NOT NULL, numero TEXT, central_ok INTEGER NOT NULL DEFAULT 0, estorno_ok INTEGER NOT NULL DEFAULT 0, cpf_h TEXT, cupom INTEGER NOT NULL DEFAULT 0, visto INTEGER NOT NULL DEFAULT 0);
      CREATE INDEX IF NOT EXISTS pedidos_mp ON pedidos(mp_id);
      CREATE TABLE IF NOT EXISTS cupons (cpf_h TEXT PRIMARY KEY, ref TEXT NOT NULL, em INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS leads (tel_h TEXT PRIMARY KEY, em INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS cotacoes (k TEXT PRIMARY KEY, em INTEGER NOT NULL, dados TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS limites (k TEXT NOT NULL, em INTEGER NOT NULL);
      CREATE INDEX IF NOT EXISTS limites_k ON limites(k,em);
      PRAGMA user_version=1;");
  }
  return $p;
}
function q(string $sql,array $a=[]): PDOStatement { $s=db()->prepare($sql); $s->execute($a); return $s; }

function json_out($d,int $code=200): never { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($d,JSON_UNESCAPED_UNICODE); exit; }
function falha(string $m,int $code=400): never { json_out(['erro'=>$m],$code); }
function cabecalhos(string $csp=''): void {
  header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin'); header('X-Frame-Options: DENY');
  header('Permissions-Policy: camera=(), microphone=(), geolocation=(), usb=()');
  if (($_SERVER['HTTPS']??'')==='on'||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https') header('Strict-Transport-Security: max-age=31536000');
  header('Content-Security-Policy: '.($csp?:"default-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; connect-src 'self' https://viacep.com.br; frame-ancestors 'none'; base-uri 'none'; form-action 'self'"));
}
function ip(): string { return substr((string)($_SERVER['REMOTE_ADDR']??'?'),0,45); }
function limite(string $nome,int $max,int $seg): void {
  $k=$nome.':'.hash('sha256',ip()); $t=time();
  if (random_int(1,50)===1) q('DELETE FROM limites WHERE em<?',[$t-86400]);
  if ((int)q('SELECT COUNT(*) FROM limites WHERE k=? AND em>?',[$k,$t-$seg])->fetchColumn()>=$max) falha('Muitas tentativas. Espera um pouquinho e tenta de novo.',429);
  q('INSERT INTO limites (k,em) VALUES (?,?)',[$k,$t]);
}

function chave_cripto(): string { $k=(string)cfg('cripto',''); if (strlen($k)!==64) throw new RuntimeException('chave de criptografia ausente'); return hex2bin($k); }
function sela(array $d): string { $iv=random_bytes(12); $c=openssl_encrypt(json_encode($d,JSON_UNESCAPED_UNICODE),'aes-256-gcm',chave_cripto(),OPENSSL_RAW_DATA,$iv,$tag); return base64_encode($iv.$tag.$c); }
function abre(string $s): array { $b=base64_decode($s,true); if ($b===false||strlen($b)<29) return []; $p=openssl_decrypt(substr($b,28),'aes-256-gcm',chave_cripto(),OPENSSL_RAW_DATA,substr($b,0,12),substr($b,12,16)); return $p===false?[]:(json_decode($p,true)?:[]); }
function hash_priv(string $s): string { return hash_hmac('sha256',$s,chave_cripto()); }
function cpf_ok(string $c): bool {
  $c=so_dig($c); if (strlen($c)!==11||preg_match('/^(\d)\1{10}$/',$c)) return false;
  for ($t=9;$t<11;$t++) { $s=0; for ($i=0;$i<$t;$i++) $s+=(int)$c[$i]*($t+1-$i); if ((int)$c[$t]!==((10*$s)%11)%10) return false; }
  return true;
}

function http(string $metodo,string $url,array $headers=[],?string $corpo=null,int $timeout=12): array {
  $ch=curl_init($url);
  curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$metodo,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>$timeout,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS|CURLPROTO_HTTP]);
  if ($corpo!==null) curl_setopt($ch,CURLOPT_POSTFIELDS,$corpo);
  $r=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
  return [$code,$r===false?'':(string)$r];
}

/* ---------- Central ---------- */
function central(string $acao,array $corpo): array {
  $url=(string)cfg('central_url',''); $k=(string)cfg('central_chave','');
  if ($url===''||strlen($k)<32) return [0,['erro'=>'central não configurada']];
  $b=json_encode($corpo,JSON_UNESCAPED_UNICODE); $ts=(string)time();
  [$c,$r]=http('POST',$url.'?a='.$acao,['Content-Type: application/json','X-Loja-Ts: '.$ts,'X-Loja-Ass: '.hash_hmac('sha256',$ts."\n".$b,$k)],$b,15);
  return [$c,json_decode($r,true)?:[]];
}
function catalogo_bruto(): array {
  $arq=dados_dir().'/catalogo.json'; $idade=is_file($arq)?time()-filemtime($arq):PHP_INT_MAX;
  if ($idade<60) return json_decode((string)file_get_contents($arq),true)?:[];
  $url=(string)cfg('central_url','');
  if ($url!=='') {
    [$c,$r]=http('GET',$url.'?a=catalogo',['Accept: application/json'],null,8);
    $d=$c===200?json_decode($r,true):null;
    if (is_array($d)) { $tmp=$arq.'.'.bin2hex(random_bytes(4)); file_put_contents($tmp,json_encode($d,JSON_UNESCAPED_UNICODE)); rename($tmp,$arq); return $d; }
    error_log("[loja] catálogo da Central falhou ($c)");
  }
  if (is_file($arq)) { @touch($arq,time()-30); return json_decode((string)file_get_contents($arq),true)?:[]; }
  return [];
}
/** Produtos agrupados por cor: ['itens'=>[id=>item], 'grupos'=>[slug=>grupo], 'cats'=>[slug=>[nome,desc,n]]] */
function loja(): array {
  static $L; if ($L) return $L;
  $itens=[]; $gr=[];
  foreach (catalogo_bruto() as $p) {
    if (!is_array($p)||!preg_match('/^[A-Za-z0-9_\-]{1,60}$/',(string)($p['id']??''))) continue;
    $fotos=array_values(array_filter((array)($p['fotos']??[]),fn($f)=>is_string($f)&&preg_match('/^[a-z0-9]{24}\.(jpg|png|webp|gif)$/',$f)));
    if (!$fotos||(float)($p['preco']??0)<=0) continue;
    $i=['id'=>$p['id'],'nome'=>txt($p['nome']??'',120),'cor'=>txt($p['corNome']??'',60),'hex'=>preg_match('/^#[0-9a-fA-F]{6}$/',(string)($p['corHex']??''))?$p['corHex']:'#dddddd',
      'preco'=>round((float)$p['preco'],2),'fotos'=>$fotos,'pronto'=>!empty($p['pronto']),'desc'=>txt($p['descricao']??'',2000,true),'dim'=>txt($p['dimensoes']??'',60),'peso'=>(float)($p['peso']??0),
      'cat'=>txt($p['categoria']??'',60),'vend'=>(int)($p['vend']??0),'atual'=>txt($p['atualizado']??'',30),'g'=>txt($p['grupo']??$p['id'],60)];
    $itens[$i['id']]=$i; $gr[$i['g']][]=$i['id'];
  }
  $grupos=[]; $usados=[];
  foreach ($gr as $g=>$ids) {
    usort($ids,fn($a,$b)=>[$itens[$b]['pronto'],$itens[$b]['vend']]<=>[$itens[$a]['pronto'],$itens[$a]['vend']]);
    $p=$itens[$ids[0]]; $s=slug($p['nome']); if (isset($usados[$s])) $s.='-'.slug(substr($g,0,6)); $usados[$s]=1;
    $cat=''; foreach ($ids as $id) if ($itens[$id]['cat']!=='') { $cat=$itens[$id]['cat']; break; }
    $grupos[$s]=['slug'=>$s,'nome'=>$p['nome'],'ids'=>$ids,'cat'=>$cat,'cslug'=>$cat!==''?slug($cat):'','preco'=>min(array_map(fn($id)=>$itens[$id]['preco'],$ids)),
      'pronto'=>(bool)array_filter($ids,fn($id)=>$itens[$id]['pronto']),'vend'=>array_sum(array_map(fn($id)=>$itens[$id]['vend'],$ids)),'atual'=>max(array_map(fn($id)=>$itens[$id]['atual'],$ids))];
    foreach ($ids as $id) $itens[$id]['slug']=$s;
  }
  uasort($grupos,fn($a,$b)=>[$b['pronto'],$b['vend']]<=>[$a['pronto'],$a['vend']]);
  $cats=[];
  foreach ($grupos as $g) if ($g['cslug']!=='') { $c=&$cats[$g['cslug']]; $c??=['slug'=>$g['cslug'],'nome'=>CAT_TXT[$g['cslug']][0]??mb_strtolower($g['cat']),'desc'=>CAT_TXT[$g['cslug']][1]??'objetos 3D de '.mb_strtolower($g['cat']),'n'=>0,'capa'=>$itens[$g['ids'][0]]['fotos'][0]]; $c['n']++; unset($c); }
  return $L=['itens'=>$itens,'grupos'=>$grupos,'cats'=>$cats];
}
function foto_url(string $id): string { return '/foto/'.$id; }

/* ---------- Frete (Melhor Envio) ---------- */
function medidas(array $p): array {
  preg_match_all('/\d+(?:[.,]\d+)?/',(string)($p['dim']??''),$x);
  $n=array_map(fn($v)=>(float)str_replace(',','.',$v),$x[0]); rsort($n);
  [$c,$l,$a]=count($n)>=3?$n:[MEDIDA_PADRAO['c'],MEDIDA_PADRAO['l'],MEDIDA_PADRAO['a']];
  return ['c'=>max(16,ceil($c)+2),'l'=>max(11,ceil($l)+2),'a'=>max(2,ceil($a)+2),'g'=>(float)($p['peso']??0)?:MEDIDA_PADRAO['g']];
}
function carrinho(array $entrada): array {
  $it=loja()['itens']; $out=[];
  foreach (array_slice($entrada,0,30) as $x) {
    $id=(string)($x['id']??''); $q=(int)($x['q']??0);
    if (!isset($it[$id])) falha('Um produto do carrinho saiu da loja. Atualiza a página e confere o carrinho.',409);
    if ($q<1||$q>20) falha('Quantidade inválida.');
    if (isset($out[$id])) $out[$id]['q']=min(20,$out[$id]['q']+$q); else $out[$id]=['id'=>$id,'q'=>$q,'p'=>$it[$id]];
  }
  if (!$out) falha('Seu carrinho está vazio.');
  return array_values($out);
}
function cotar(string $cep,array $cart): array {
  if (strlen($cep)!==8) return ['erro'=>'CEP precisa ter 8 números.'];
  $k=hash('sha256',$cep.'|'.json_encode(array_map(fn($i)=>[$i['id'],$i['q'],$i['p']['preco']],$cart)));
  $r=q('SELECT dados FROM cotacoes WHERE k=? AND em>?',[$k,time()-1800])->fetchColumn();
  if ($r) return json_decode($r,true);
  $prods=[]; $sob=false;
  foreach ($cart as $i) { $m=medidas($i['p']); $sob=$sob||!$i['p']['pronto'];
    $prods[]=['id'=>$i['id'],'width'=>$m['l'],'height'=>$m['a'],'length'=>$m['c'],'weight'=>round(($m['g']+EMBALAGEM_G/count($cart))/1000,3),'insurance_value'=>$i['p']['preco'],'quantity'=>$i['q']]; }
  $tok=(string)cfg('melhorenvio_token',''); if ($tok==='') return ['erro'=>'Frete indisponível no momento. Chama a gente no WhatsApp.'];
  $base=(string)cfg('me_base','')?:(cfg('melhorenvio_sandbox')?'https://sandbox.melhorenvio.com.br':'https://www.melhorenvio.com.br');
  [$code,$r]=http('POST',$base.'/api/v2/me/shipment/calculate',['Accept: application/json','Content-Type: application/json','Authorization: Bearer '.$tok,'User-Agent: ctrlpe-loja ('.cfg('contato','contato@ctrlpe.com.br').')'],
    json_encode(['from'=>['postal_code'=>CEP_ORIGEM],'to'=>['postal_code'=>$cep],'products'=>$prods,'options'=>['receipt'=>false,'own_hand'=>false],'services'=>SERVICOS]));
  $d=json_decode($r,true);
  if ($code!==200||!is_array($d)) { error_log("[frete] $code ".substr($r,0,300)); return ['erro'=>'Não consegui calcular o frete agora. Tenta de novo em instantes.']; }
  $prod=$sob?(int)cfg('dias_producao',5):(int)cfg('dias_pronta',2); $op=[];
  foreach ($d as $s) {
    if (!is_array($s)||!empty($s['error'])||!isset($s['custom_price'])) continue;
    $dias=(int)($s['custom_delivery_time']??$s['delivery_time']??0);
    $op[]=['id'=>(int)$s['id'],'nome'=>txt(trim(($s['company']['name']??'').' '.($s['name']??'')),60),'preco'=>round((float)$s['custom_price'],2),'dias_envio'=>$dias,'dias_total'=>$dias+$prod];
  }
  usort($op,fn($a,$b)=>$a['preco']<=>$b['preco']);
  $res=$op?['opcoes'=>$op,'producao'=>$prod]:['erro'=>'Nenhum frete disponível para esse CEP.'];
  if ($op) q('INSERT OR REPLACE INTO cotacoes (k,em,dados) VALUES (?,?,?)',[$k,time(),json_encode($res,JSON_UNESCAPED_UNICODE)]);
  return $res;
}

/* ---------- Mercado Pago ---------- */
function mp(string $metodo,string $caminho,?array $corpo=null,string $idem=''): array {
  $h=['Authorization: Bearer '.cfg('mp_token',''),'Content-Type: application/json']; if ($idem!=='') $h[]='X-Idempotency-Key: '.$idem;
  [$c,$r]=http($metodo,rtrim((string)cfg('mp_base','https://api.mercadopago.com'),'/').$caminho,$h,$corpo===null?null:json_encode($corpo,JSON_UNESCAPED_UNICODE),25);
  return [$c,json_decode($r,true)?:[]];
}
function pedido(string $ref): ?array { $r=q('SELECT * FROM pedidos WHERE ref=?',[$ref])->fetch(); return $r?:null; }
const ST_MP=['approved'=>'aprovado','authorized'=>'pendente','pending'=>'pendente','in_process'=>'pendente','in_mediation'=>'aprovado','rejected'=>'recusado','cancelled'=>'cancelado','refunded'=>'estornado','charged_back'=>'estornado'];
/** Aplica um pagamento lido do próprio Mercado Pago ao pedido e avisa a Central. */
function aplica_pagamento(array $pg): ?array {
  $ref=(string)($pg['external_reference']??''); $p=$ref!==''?pedido($ref):null;
  if (!$p) return null;
  if ($p['mp_id']&&(string)$p['mp_id']!==(string)($pg['id']??'')) return $p;
  $st=ST_MP[(string)($pg['status']??'')]??'pendente';
  if ($st==='aprovado'&&(abs((float)($pg['transaction_amount']??0)-(float)$p['total'])>0.01||($pg['currency_id']??'BRL')!=='BRL')) { error_log("[loja] valor diferente no pedido $ref"); $st='pendente'; }
  if ($p['status']==='estornado') $st='estornado';
  if ($st!==$p['status']) {
    q('UPDATE pedidos SET status=?,mp_id=?,atualizado=? WHERE ref=?',[$st,(string)$pg['id'],time(),$ref]);
    if ($st==='aprovado'&&$p['cupom']&&$p['cpf_h']) q('INSERT OR IGNORE INTO cupons (cpf_h,ref,em) VALUES (?,?,?)',[$p['cpf_h'],$ref,time()]);
    if (in_array($st,['recusado','cancelado'],true)) q('DELETE FROM cupons WHERE ref=?',[$ref]);
  }
  envia_central($ref);
  return pedido($ref);
}
function envia_central(string $ref): void {
  $p=pedido($ref); if (!$p) return;
  if ($p['status']==='aprovado'&&!$p['central_ok']) {
    $d=abre($p['dados']); $c=$d['cliente']??[];
    [$code,$r]=central('pedido',['mpId'=>$p['mp_id'],'forma'=>$p['forma'],'frete'=>$d['frete']['preco']??0,'desconto'=>$d['desconto']??0,'envio'=>$d['frete']['nome']??'','cupom'=>$d['cupom']??'','parcelas'=>$d['parcelas']??1,'prazoEntrega'=>$d['prazo']??'',
      'cliente'=>['nome'=>$c['nome']??'','email'=>$c['email']??'','tel'=>$c['tel']??'','rua'=>$c['rua']??'','numero'=>$c['numero']??'','complemento'=>$c['complemento']??'','bairro'=>$c['bairro']??'','cidade'=>$c['cidade']??'','uf'=>$c['uf']??'','cep'=>$c['cep']??''],
      'itens'=>array_map(fn($i)=>['id'=>$i['id'],'q'=>$i['q'],'pu'=>$i['pu'],'cor'=>$i['cor']],$d['itens']??[])]);
    if ($code===200&&!empty($r['numero'])) q('UPDATE pedidos SET central_ok=1,numero=? WHERE ref=?',[txt($r['numero'],20),$ref]);
    else error_log("[loja] Central não recebeu o pedido $ref ($code) ".json_encode($r,JSON_UNESCAPED_UNICODE));
  }
  if ($p['status']==='estornado'&&$p['central_ok']&&!$p['estorno_ok']) {
    [$code]=central('estorno',['mpId'=>$p['mp_id'],'motivo'=>'Mercado Pago']);
    if ($code===200) q('UPDATE pedidos SET estorno_ok=1 WHERE ref=?',[$ref]);
  }
}
/** Pedidos aprovados que ainda não chegaram na Central: tenta de novo (chamado de vez em quando). */
function reenvia_pendentes(): void {
  if (random_int(1,10)!==1) return;
  foreach (q("SELECT ref FROM pedidos WHERE (status='aprovado' AND central_ok=0) OR (status='estornado' AND central_ok=1 AND estorno_ok=0) LIMIT 5")->fetchAll() as $r) envia_central($r['ref']);
}
