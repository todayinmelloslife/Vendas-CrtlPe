<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
cabecalhos("default-src 'none'; frame-ancestors 'none'");
set_exception_handler(function(Throwable $e){ error_log('[loja] '.$e->getMessage().' @'.$e->getFile().':'.$e->getLine()); if (!headers_sent()) json_out(['erro'=>'Erro interno. Tenta de novo.'],500); });
if (!instalado()) falha('Loja em manutenção.',503);
$a=(string)($_GET['a']??'');
if ($a==='status') {
  $ref=(string)($_GET['ref']??''); if (!preg_match('/^[a-z0-9]{24}$/',$ref)) falha('pedido não encontrado',404);
  $p=pedido($ref); if (!$p) falha('pedido não encontrado',404);
  limite('status',120,60);
  if ($p['status']==='pendente'&&$p['mp_id']&&time()-(int)$p['visto']>=4) {
    q('UPDATE pedidos SET visto=? WHERE ref=?',[time(),$ref]);
    [$c,$pg]=mp('GET','/v1/payments/'.rawurlencode($p['mp_id'])); if ($c===200) $p=aplica_pagamento($pg)??$p;
  } elseif ($p['status']==='aprovado'&&!$p['central_ok']) { envia_central($ref); $p=pedido($ref); }
  $d=abre($p['dados']);
  json_out(['status'=>$p['status'],'numero'=>$p['numero'],'forma'=>$p['forma'],'total'=>(float)$p['total'],'pix'=>$p['status']==='pendente'?($d['pix']??null):null]);
}
if ($_SERVER['REQUEST_METHOD']!=='POST') falha('método',405);
$o=$_SERVER['HTTP_ORIGIN']??''; if ($o===''||strcasecmp((string)parse_url($o,PHP_URL_HOST),explode(':',$_SERVER['HTTP_HOST']??'')[0])!==0) falha('origem não permitida',403);
if (!str_starts_with($_SERVER['CONTENT_TYPE']??'','application/json')) falha('formato inválido',415);
$raw=(string)file_get_contents('php://input',false,null,0,40001); if (strlen($raw)>40000) falha('envio grande demais',413);
$in=json_decode($raw,true); if (!is_array($in)) falha('dados inválidos');
reenvia_pendentes();

switch ($a) {
case 'frete':
  limite('frete',30,60);
  $cart=carrinho((array)($in['itens']??[])); $r=cotar(so_dig((string)($in['cep']??'')),$cart);
  json_out($r,isset($r['erro'])?422:200);

case 'cupom':
  limite('cupom',20,600);
  $cod=strtoupper(txt($in['codigo']??'',30)); $ok=$cod!==''&&hash_equals(strtoupper((string)cfg('cupom_codigo','PATINHO')),$cod);
  json_out($ok?['ok'=>true,'codigo'=>$cod,'pct'=>(float)cfg('cupom_pct',10)]:['erro'=>'Esse cupom não existe.'],$ok?200:422);

case 'lead':
  limite('lead',5,3600);
  $tel=so_dig((string)($in['tel']??'')); if (strlen($tel)<10||strlen($tel)>11) falha('Coloca o número com DDD.');
  if (empty($in['aceite'])) falha('Precisa aceitar receber mensagens.');
  $h=hash_priv('tel:'.$tel);
  if (!q('SELECT 1 FROM leads WHERE tel_h=?',[$h])->fetch()) { q('INSERT INTO leads (tel_h,em) VALUES (?,?)',[$h,time()]); central('lead',['tel'=>$tel]); }
  json_out(['ok'=>true,'cupom'=>(string)cfg('cupom_codigo','PATINHO'),'pct'=>(float)cfg('cupom_pct',10)]);

case 'pagar':
  limite('pagar',12,600);
  $cart=carrinho((array)($in['itens']??[]));
  $c=(array)($in['cliente']??[]); $f=(array)($in['formData']??[]);
  $cli=['nome'=>txt($c['nome']??'',80),'email'=>strtolower(txt($c['email']??'',120)),'tel'=>txt($c['tel']??'',20),'cpf'=>so_dig((string)($c['cpf']??'')),'cep'=>so_dig((string)($c['cep']??'')),'rua'=>txt($c['rua']??'',120),'numero'=>txt($c['numero']??'',20),'complemento'=>txt($c['complemento']??'',80),'bairro'=>txt($c['bairro']??'',80),'cidade'=>txt($c['cidade']??'',80),'uf'=>strtoupper(txt($c['uf']??'',2))];
  if (mb_strlen($cli['nome'])<5||!str_contains($cli['nome'],' ')) falha('Coloca seu nome completo.');
  if (!filter_var($cli['email'],FILTER_VALIDATE_EMAIL)) falha('E-mail inválido.');
  if (strlen(so_dig($cli['tel']))<10) falha('Coloca o celular com DDD.');
  if (!cpf_ok($cli['cpf'])) falha('CPF inválido.');
  if (strlen($cli['cep'])!==8||$cli['rua']===''||$cli['numero']===''||$cli['bairro']===''||$cli['cidade']===''||!preg_match('/^[A-Z]{2}$/',$cli['uf'])) falha('Confere o endereço de entrega.');
  $cot=cotar($cli['cep'],$cart); if (isset($cot['erro'])) falha($cot['erro'],422);
  $fr=null; foreach ($cot['opcoes'] as $x) if ($x['id']===(int)($in['frete']??0)) $fr=$x; if (!$fr) falha('Escolhe o frete de novo.',409);
  $metodo=txt($f['payment_method_id']??'',30); $pix=$metodo==='pix';
  if (!$pix&&(!preg_match('/^[A-Za-z0-9]{8,64}$/',(string)($f['token']??''))||!preg_match('/^[a-z_]{2,30}$/',$metodo))) falha('Dados do cartão incompletos.');
  $parc=$pix?1:max(1,min((int)cfg('max_parcelas',3),(int)($f['installments']??1)));
  $sub=round(array_sum(array_map(fn($i)=>$i['p']['preco']*$i['q'],$cart)),2);
  $cpfh=hash_priv('cpf:'.$cli['cpf']); $cupom=''; $desc=0.0;
  if (($cc=strtoupper(txt($in['cupom']??'',30)))!=='') {
    if (!hash_equals(strtoupper((string)cfg('cupom_codigo','PATINHO')),$cc)) falha('Esse cupom não existe.',422);
    if (q('SELECT 1 FROM cupons WHERE cpf_h=?',[$cpfh])->fetch()) falha('O cupom de primeira compra já foi usado nesse CPF.',422);
    $cupom=$cc; $desc=round($sub*(float)cfg('cupom_pct',10)/100,2);
  }
  if ($pix) $desc=round($desc+($sub-$desc)*pix_pct()/100,2);
  $total=round($sub-$desc+$fr['preco'],2);
  if ($total<1) falha('Valor inválido.');
  $ref=''; $al='abcdefghijklmnopqrstuvwxyz0123456789'; for ($i=0;$i<24;$i++) $ref.=$al[random_int(0,35)];
  $prazo=(new DateTimeImmutable('today'))->modify('+'.((int)$fr['dias_total']+2).' weekdays')->format('Y-m-d');
  $itens=array_map(fn($i)=>['id'=>$i['id'],'q'=>$i['q'],'pu'=>$i['p']['preco'],'nome'=>$i['p']['nome'],'cor'=>$i['p']['cor']],$cart);
  $dados=['cliente'=>$cli,'itens'=>$itens,'frete'=>$fr,'cupom'=>$cupom,'desconto'=>$desc,'parcelas'=>$parc,'prazo'=>$prazo,'sub'=>$sub];
  q('INSERT INTO pedidos (ref,criado,atualizado,status,forma,total,dados,cpf_h,cupom) VALUES (?,?,?,?,?,?,?,?,?)',[$ref,time(),time(),'novo',$pix?'pix':'cartao',$total,sela($dados),$cpfh,$cupom!==''?1:0]);
  if ($cupom!==''&&!q('INSERT OR IGNORE INTO cupons (cpf_h,ref,em) VALUES (?,?,?)',[$cpfh,$ref,time()])->rowCount()) { q("UPDATE pedidos SET status='cancelado' WHERE ref=?",[$ref]); falha('O cupom de primeira compra já foi usado nesse CPF.',422); }
  [$nome,$sobre]=array_pad(explode(' ',$cli['nome'],2),2,'');
  $corpo=['transaction_amount'=>$total,'description'=>'ctrl pê · pedido '.strtoupper(substr($ref,0,8)),'payment_method_id'=>$metodo,'external_reference'=>$ref,'statement_descriptor'=>'CTRLPE',
    'notification_url'=>base_url().'/webhook.php','installments'=>$parc,
    'payer'=>['email'=>$cli['email'],'first_name'=>$nome,'last_name'=>$sobre,'identification'=>['type'=>'CPF','number'=>$cli['cpf']]],
    'additional_info'=>['items'=>array_map(fn($i)=>['id'=>$i['id'],'title'=>mb_substr($i['nome'].($i['cor']?' · '.$i['cor']:''),0,120),'quantity'=>$i['q'],'unit_price'=>$i['pu'],'category_id'=>'home'],$itens),
      'payer'=>['first_name'=>$nome,'last_name'=>$sobre,'phone'=>['area_code'=>substr(so_dig($cli['tel']),0,2),'number'=>substr(so_dig($cli['tel']),2)]],
      'shipments'=>['receiver_address'=>['zip_code'=>$cli['cep'],'state_name'=>$cli['uf'],'city_name'=>$cli['cidade'],'street_name'=>$cli['rua'],'street_number'=>$cli['numero']]]]];
  if ($pix) $corpo['date_of_expiration']=(new DateTimeImmutable('+30 minutes'))->format('Y-m-d\TH:i:s.vP');
  else { $corpo['token']=(string)$f['token']; if (!empty($f['issuer_id'])) $corpo['issuer_id']=(string)(int)$f['issuer_id']; }
  [$code,$pg]=mp('POST','/v1/payments',$corpo,$ref);
  if (!in_array($code,[200,201],true)||empty($pg['id'])) {
    error_log("[loja] Mercado Pago recusou ($code) ".substr(json_encode($pg,JSON_UNESCAPED_UNICODE),0,400));
    q("UPDATE pedidos SET status='recusado',atualizado=? WHERE ref=?",[time(),$ref]); q('DELETE FROM cupons WHERE ref=?',[$ref]);
    falha('O pagamento não foi aceito. Confere os dados ou tenta outra forma de pagamento.',402);
  }
  q('UPDATE pedidos SET mp_id=?,status=? WHERE ref=?',[(string)$pg['id'],'pendente',$ref]);
  if ($pix) { $t=$pg['point_of_interaction']['transaction_data']??[]; $dados['pix']=['codigo'=>txt($t['qr_code']??'',600),'qr'=>preg_match('/^[A-Za-z0-9+\/=]+$/',(string)($t['qr_code_base64']??''))?$t['qr_code_base64']:'','expira'=>time()+1800];
    q('UPDATE pedidos SET dados=? WHERE ref=?',[sela($dados),$ref]); }
  $p=aplica_pagamento($pg)??pedido($ref);
  $motivo=['cc_rejected_insufficient_amount'=>'Saldo ou limite insuficiente.','cc_rejected_bad_filled_security_code'=>'Código de segurança errado.','cc_rejected_bad_filled_date'=>'Validade do cartão errada.','cc_rejected_bad_filled_other'=>'Confere os dados do cartão.','cc_rejected_call_for_authorize'=>'O banco pediu para você autorizar o pagamento. Liga para o banco e tenta de novo.','cc_rejected_high_risk'=>'O pagamento foi recusado por segurança. Tenta o Pix.'][(string)($pg['status_detail']??'')]??'';
  json_out(['ref'=>$ref,'status'=>$p['status'],'numero'=>$p['numero'],'motivo'=>$motivo,'pix'=>$pix?$dados['pix']:null]);
}
falha('ação desconhecida',404);
