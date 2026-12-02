<?php
// Mercado Pago + Melhor Envio de mentira, só para os testes (php -S 127.0.0.1:8091 testes/mock_servicos.php)
$u=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); $m=$_SERVER['REQUEST_METHOD']; $auth=$_SERVER['HTTP_AUTHORIZATION']??'';
$db=sys_get_temp_dir().'/mock-mp.json'; $P=is_file($db)?json_decode(file_get_contents($db),true):[]; $P=$P?:[];
$in=json_decode(file_get_contents('php://input'),true)?:[];
function sai($d,$c=200){http_response_code($c);header('Content-Type: application/json');echo json_encode($d);exit;}
if ($u==='/api/v2/me/shipment/calculate') { if ($auth!=='Bearer me-ok') sai(['message'=>'Unauthenticated.'],401);
  $kg=array_sum(array_map(fn($p)=>$p['weight']*$p['quantity'],$in['products']??[]));
  sai([['id'=>1,'name'=>'PAC','company'=>['name'=>'Correios'],'custom_price'=>number_format(18+$kg*5,2,'.',''),'custom_delivery_time'=>7],['id'=>2,'name'=>'SEDEX','company'=>['name'=>'Correios'],'custom_price'=>number_format(30+$kg*8,2,'.',''),'custom_delivery_time'=>2],['id'=>17,'name'=>'Mini Envios','error'=>'Dimensões excedem']]); }
if ($u==='/api/v2/me') sai($auth==='Bearer me-ok'?['id'=>1]:['message'=>'Unauthenticated.'],$auth==='Bearer me-ok'?200:401);
if ($u==='/users/me') sai($auth==='Bearer mp-ok'?['id'=>1]:['message'=>'invalid'],$auth==='Bearer mp-ok'?200:401);
if (preg_match('#^/_mock/(\w+)/(\d+)$#',$u,$x)) { $P[$x[2]]['status']=$x[1]; file_put_contents($db,json_encode($P)); sai(['ok'=>true]); }
if ($u==='/_mock/reset') { @unlink($db); sai(['ok'=>true]); }
if ($u==='/_mock/all') sai((object)$P);
if ($auth!=='Bearer mp-ok') sai(['message'=>'unauthorized'],401);
if ($u==='/v1/payments'&&$m==='POST') {
  $k=$_SERVER['HTTP_X_IDEMPOTENCY_KEY']??''; if ($k==='') sai(['message'=>'idempotency'],400);
  foreach ($P as $p) if ($p['_k']===$k) sai($p,201);
  $id=(string)(9000000+count($P)+1); $pix=$in['payment_method_id']==='pix';
  $st=$pix?'pending':(($in['token']??'')==='recusa0000'?'rejected':'approved');
  $p=['id'=>(int)$id,'status'=>$st,'status_detail'=>$st==='rejected'?'cc_rejected_insufficient_amount':'accredited','transaction_amount'=>$in['transaction_amount'],'currency_id'=>'BRL','external_reference'=>$in['external_reference'],'payment_method_id'=>$in['payment_method_id'],'installments'=>$in['installments']??1,'_k'=>$k,'_req'=>$in];
  if ($pix) $p['point_of_interaction']=['transaction_data'=>['qr_code'=>'00020126580014br.gov.bcb.pix-teste-'.$id,'qr_code_base64'=>'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==']];
  $P[$id]=$p; file_put_contents($db,json_encode($P)); sai($p,201); }
if (preg_match('#^/v1/payments/(\d+)$#',$u,$x)) { $p=$P[$x[1]]??null; if (!$p) sai(['message'=>'not found'],404); sai($p); }
sai(['message'=>'?'],404);
