<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
cabecalhos("default-src 'none'");
if (!instalado()||$_SERVER['REQUEST_METHOD']!=='POST') json_out(['ok'=>false],405);
$raw=(string)file_get_contents('php://input',false,null,0,20001); $in=json_decode($raw,true)?:[];
$id=(string)($_GET['data_id']??($in['data']['id']??($_GET['id']??''))); $tipo=(string)($_GET['type']??$in['type']??$_GET['topic']??'');
if ($tipo!=='payment'||!preg_match('/^\d{1,30}$/',$id)) json_out(['ok'=>true]);
$seg=(string)cfg('mp_webhook_secret','');
limite('webhook',120,60);
if ($seg!==''&&isset($_SERVER['HTTP_X_SIGNATURE'])) {
  $p=[]; foreach (explode(',',(string)($_SERVER['HTTP_X_SIGNATURE']??'')) as $x) { [$k,$v]=array_pad(explode('=',trim($x),2),2,''); $p[$k]=$v; }
  $man='id:'.strtolower($id).';request-id:'.($_SERVER['HTTP_X_REQUEST_ID']??'').';ts:'.($p['ts']??'').';';
  if (empty($p['v1'])||!hash_equals(hash_hmac('sha256',$man,$seg),$p['v1'])) { error_log('[loja] webhook com assinatura inválida'); json_out(['ok'=>false],401); }
}
[$c,$pg]=mp('GET','/v1/payments/'.$id);
if ($c!==200) json_out(['ok'=>false],502);
aplica_pagamento($pg);
reenvia_pendentes();
json_out(['ok'=>true]);
