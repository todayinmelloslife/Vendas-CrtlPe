<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
cabecalhos("default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
$https=($_SERVER['HTTPS']??'')==='on'||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https'||in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true);
$atual=instalado()?cfg():[]; $msg=''; $ok=false;
const CAMPOS=[
 'site_url'=>['Endereço da loja','https://ctrlpe.com.br','Com https://, sem barra no fim.'],
 'central_url'=>['Endereço da Central (aparece quando gera a chave)','https://central.dudamello.com.br/loja.php',''],
 'central_chave'=>['Chave da loja (gerada na Central em Configurações → Loja virtual)','','Fica guardada fora da pasta do site.'],
 'mp_public'=>['Mercado Pago: Public Key','APP_USR-…','Mercado Pago → Suas integrações → Credenciais de produção.'],
 'mp_token'=>['Mercado Pago: Access Token','APP_USR-…',''],
 'mp_webhook_secret'=>['Mercado Pago: assinatura secreta das notificações','','Suas integrações → Webhooks. URL: [loja]/webhook.php, evento "Pagamentos".'],
 'melhorenvio_token'=>['Melhor Envio: token','','Melhor Envio → Integrações → Permissões de acesso → Gerar token (marque "shipping-calculate").'],
 'contato'=>['E-mail de contato da loja','oi@ctrlpe.com.br',''],
 'whatsapp'=>['WhatsApp (com DDD)','41992151906',''],
 'instagram'=>['Instagram','ctrlpe',''],'tiktok'=>['TikTok','ctrlpe',''],'cnpj'=>['CNPJ (opcional)','',''],
 'cupom_codigo'=>['Cupom de primeira compra','PATINHO',''],'cupom_pct'=>['Desconto do cupom (%)','10',''],'pix_desconto'=>['Desconto no Pix (%)','5',''],'max_parcelas'=>['Máximo de parcelas no cartão','3','']];
const SEGREDOS=['central_chave','mp_token','mp_webhook_secret','melhorenvio_token'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
  try {
    if (!$https) throw new Exception('Abra esta página com https://.');
    $o=$_SERVER['HTTP_ORIGIN']??''; if ($o!==''&&strcasecmp((string)parse_url($o,PHP_URL_HOST),explode(':',$_SERVER['HTTP_HOST']??'')[0])!==0) throw new Exception('Origem inválida.');
    if ($atual) { usleep(random_int(300000,800000)); if (!hash_equals((string)($atual['central_chave']??''),trim((string)($_POST['senha']??'')))) throw new Exception('A chave atual da loja não confere.'); }
    $c=$atual; foreach (CAMPOS as $k=>$_) { $v=trim((string)($_POST[$k]??'')); if ($v!==''||!in_array($k,SEGREDOS,true)) $c[$k]=$v; }
    $c['site_url']=rtrim($c['site_url'],'/'); $c['whatsapp']=so_dig($c['whatsapp']); if (strlen($c['whatsapp'])<=11) $c['whatsapp']='55'.$c['whatsapp'];
    foreach (['cupom_pct','pix_desconto'] as $k) $c[$k]=max(0,min(50,(float)str_replace(',','.',$c[$k])));
    $c['max_parcelas']=max(1,min(12,(int)$c['max_parcelas'])); $c['cupom_codigo']=strtoupper(preg_replace('/[^A-Za-z0-9]/','',$c['cupom_codigo'])?:'PATINHO');
    $c['melhorenvio_sandbox']=!empty($_POST['melhorenvio_sandbox']); $c['cripto']??=bin2hex(random_bytes(32));
    if (!preg_match('#^https://[a-z0-9.\-]+(:\d+)?$#i',$c['site_url'])&&!str_starts_with($c['site_url'],'http://127.0.0.1')) throw new Exception('Endereço da loja inválido (use https://...).');
    if (!preg_match('#^https?://\S+/loja\.php$#',$c['central_url'])) throw new Exception('Endereço da Central inválido: precisa terminar em /loja.php.');
    if (strlen($c['central_chave']??'')!==64) throw new Exception('A chave da loja tem 64 letras e números. Copie de novo na Central.');
    foreach (['mp_public','mp_token'] as $k) if (($c[$k]??'')==='') throw new Exception('Faltam as credenciais do Mercado Pago.');
    $b='{}'; $ts=(string)time();
    [$code]=http('POST',$c['central_url'].'?a=ping',['Content-Type: application/json','X-Loja-Ts: '.$ts,'X-Loja-Ass: '.hash_hmac('sha256',$ts."\n".$b,$c['central_chave'])],$b,10);
    if ($code!==200) throw new Exception($code===401?'A Central recusou a chave. Gere uma chave nova na Central e cole aqui.':"Não consegui falar com a Central (código $code). Confere o endereço.");
    [$code]=http('GET',rtrim((string)($c['mp_base']??'https://api.mercadopago.com'),'/').'/users/me',['Authorization: Bearer '.$c['mp_token']],null,10);
    if ($code!==200) throw new Exception('O Mercado Pago recusou o Access Token. Confere se copiou o de produção inteiro.');
    $aviso='';
    if (($c['melhorenvio_token']??'')!=='') { [$code]=http('GET',(($c['me_base']??'')?:($c['melhorenvio_sandbox']?'https://sandbox.melhorenvio.com.br':'https://www.melhorenvio.com.br')).'/api/v2/me',['Accept: application/json','Authorization: Bearer '.$c['melhorenvio_token'],'User-Agent: ctrlpe-loja ('.$c['contato'].')'],null,10);
      if ($code!==200) $aviso=' Atenção: o Melhor Envio recusou o token, então o frete não vai calcular até você colocar um token válido.'; }
    else $aviso=' Atenção: sem token do Melhor Envio o frete não calcula.';
    dados_dir();
    $tmp=cfg_arq().'.tmp'; file_put_contents($tmp,"<?php\nreturn ".var_export($c,true).";\n",LOCK_EX); @chmod($tmp,0600); rename($tmp,cfg_arq());
    if (function_exists('opcache_invalidate')) @opcache_invalidate(cfg_arq(),true);
    @unlink(dados_dir().'/catalogo.json');
    $ok=true; $msg='Tudo certo! A loja está ligada na Central e no Mercado Pago.'.$aviso; $atual=$c;
  } catch (Throwable $e) { $msg=$e->getMessage(); }
}
$v=fn($k)=>e($_POST[$k]??(in_array($k,SEGREDOS,true)?'':($atual[$k]??'')));
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Instalar a loja ctrl pê</title><link rel="stylesheet" href="/assets/loja.css"></head><body>
<section class="band"><div class="w ck2"><form method="post" autocomplete="off"><h1 class="h h2"><?= $atual?'ajustar a loja':'instalar a loja' ?></h1>
<?php if ($msg): ?><p class="<?= $ok?'note':'err' ?>"><?= e($msg) ?></p><?php endif ?>
<?php if (!$https): ?><p class="err">Abra esta página com https:// para continuar.</p><?php endif ?>
<?php if ($atual): ?><fieldset><legend>para mudar alguma coisa</legend><label>Chave atual da loja (a mesma da Central)<input name="senha" type="password" required></label><small class="mut">Campos de chave deixados em branco continuam como estão.</small></fieldset><?php endif ?>
<fieldset><legend>configuração</legend><div class="fg"><?php foreach (CAMPOS as $k=>[$l,$ph,$h]): ?><label class="w2"><?= e($l) ?><input name="<?= $k ?>" <?= in_array($k,SEGREDOS,true)?'type="password"':'' ?> value="<?= $v($k) ?>" placeholder="<?= e($ph) ?>"><?php if ($h): ?><small class="mut"><?= e($h) ?></small><?php endif ?></label><?php endforeach ?>
<label class="w2"><span><input type="checkbox" name="melhorenvio_sandbox" <?= !empty($atual['melhorenvio_sandbox'])?'checked':'' ?>> o token do Melhor Envio é de teste (sandbox)</span></label></div></fieldset>
<button class="btn k"><?= $atual?'salvar ajustes':'instalar' ?></button></form>
<aside class="resumo"><b>o que esta página faz</b><p>Liga a loja na Central (produtos e pedidos), no Mercado Pago (pagamento) e no Melhor Envio (frete).</p><p>As chaves ficam num arquivo fora da pasta do site, que o "Reimplantar" da Hostinger não apaga.</p><p>Antes de salvar, a página testa cada ligação.</p></aside></div></section></body></html>
