<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
$id=(string)($_GET['id']??'');
$tipos=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif'];
if (!preg_match('/^[a-z0-9]{24}\.(jpg|png|webp|gif)$/',$id,$m)||!instalado()) { http_response_code(404); exit; }
$dir=dados_dir().'/fotos'; if (!is_dir($dir)) @mkdir($dir,0750,true);
$arq="$dir/$id";
if (!is_file($arq)) {
  $ok=false; foreach (loja()['itens'] as $i) if (in_array($id,$i['fotos'],true)) { $ok=true; break; }
  if (!$ok) { http_response_code(404); exit; }
  [$c,$r]=http('GET',cfg('central_url').'?a=foto&id='.$id,[],null,15);
  $info=@getimagesizefromstring($r);
  if ($c!==200||!$info||!in_array($info['mime'],$tipos,true)||strlen($r)>15*1024*1024) { http_response_code(502); exit; }
  $tmp=$arq.'.'.bin2hex(random_bytes(4)); file_put_contents($tmp,$r); rename($tmp,$arq);
}
header('Content-Type: '.$tipos[$m[1]]); header('Content-Length: '.filesize($arq));
header('Cache-Control: public, max-age=31536000, immutable'); header('X-Content-Type-Options: nosniff'); header("Content-Security-Policy: default-src 'none'; sandbox");
readfile($arq);
