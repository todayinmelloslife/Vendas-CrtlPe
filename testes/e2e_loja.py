# Teste ponta a ponta: loja (8092) + Central real (8088) + Mercado Pago/Melhor Envio de mentira (8091).
# Rode da raiz do Vendas-CrtlPe, com a Central do Loja-3d já instalada na 8088 (veja testes/README).
import asyncio,json,os,re,subprocess,time,hmac,hashlib,urllib.request,urllib.error,shutil,sys
from playwright.async_api import async_playwright
R=os.path.abspath(os.path.dirname(__file__)+'/..');L='http://127.0.0.1:8092';M='http://127.0.0.1:8091';falhas=[]
K='a1'*32;WH='segredo-webhook'
def ok(c,m): print(('ok  ' if c else 'FALHOU ')+m); c or falhas.append(m)
def sql(s): return subprocess.run(['mysql','-uroot','central','-N','-e',s],capture_output=True,text=True,check=True).stdout
def seq(): sql('INSERT INTO seqgen () VALUES ()'); return int(sql('SELECT MAX(id) FROM seqgen'))
def put(path,d): sql("REPLACE INTO docs (path,col,data,version,seq,deleted,updated_at,updated_by) VALUES ('%s','%s','%s',1,%d,0,UTC_TIMESTAMP(),'teste')"%(path,path.rsplit('/',1)[0],json.dumps(d,ensure_ascii=False).replace("\\","\\\\").replace("'","''"),seq()))
def doc(path): r=sql("SELECT data FROM docs WHERE path='%s' AND deleted=0"%path).strip(); return json.loads(r) if r else None
def get(u,h=None):
  try: r=urllib.request.urlopen(urllib.request.Request(u,headers=h or {}));return r.status,r.read().decode('utf-8','replace'),r.headers
  except urllib.error.HTTPError as e: return e.code,e.read().decode('utf-8','replace'),e.headers
def post(u,d,h=None,raw=None):
  b=raw if raw is not None else json.dumps(d).encode();hh={'Content-Type':'application/json','Origin':L};hh.update(h or {})
  try: r=urllib.request.urlopen(urllib.request.Request(u,data=b,headers=hh,method='POST'));return r.status,json.loads(r.read() or b'{}')
  except urllib.error.HTTPError as e:
    t=e.read()
    try: return e.code,json.loads(t)
    except Exception: return e.code,{'raw':t.decode()}
# ---------- preparar Central ----------
up=R+'/../loja-3d/central-uploads';os.makedirs(up,exist_ok=True);fotos=sorted(os.listdir(R+'/../loja-3d/catalogo/fotos'))
def foto(n,src):
  f=(n*24)[:24]+'.jpg';shutil.copy(R+'/../loja-3d/catalogo/fotos/'+src,up+'/'+f);sql("REPLACE INTO files VALUES ('%s','image/jpeg',100,'teste',UTC_TIMESTAMP())"%f);return f
sql("UPDATE docs SET deleted=1 WHERE col='produtos'");sql("DELETE FROM docs WHERE path LIKE 'pedidos/site%'")
b=dict(tipo='produto',bom=[],custoManual=5)
put('produtos/tvr',{**b,'nome':'Mini TV retrô','preco':59.9,'fotos':[foto('t',fotos[0]),foto('u',fotos[1])],'grupo':'tvg','corNome':'Rosa','corHex':'#f4a7c3','categoria':'Decoração','dimensoes':'10 × 8 × 6 cm','peso':120,'descricao':'Mini TV retrô impressa em 3D.\nFica linda na estante.','est':{'pronto':5,'reservado':0}})
put('produtos/tvl',{**b,'nome':'Mini TV retrô','preco':59.9,'fotos':[foto('v',fotos[2])],'grupo':'tvg','corNome':'Laranja','corHex':'#f59a3c','categoria':'Decoração','est':{'pronto':0,'reservado':0}})
put('produtos/chv',{**b,'nome':'Chaveiro câmera <instantânea>','preco':19.9,'fotos':[foto('c',fotos[3])],'categoria':'Acessórios','peso':15,'est':{'pronto':0,'reservado':0}})
for i in range(10): put('produtos/x%d'%i,{**b,'nome':'Peça 3D %d'%i,'preco':10+i,'fotos':[foto(chr(100+i),fotos[4+i])],'categoria':'Setup','est':{'pronto':0,'reservado':0}})
put('produtos/oculto',{**b,'nome':'Escondido','preco':10,'fotos':[foto('o',fotos[20])],'escondeLoja':True})
sql("REPLACE INTO ajustes (k,v) VALUES ('loja_segredo','%s')"%K)
# ---------- preparar loja ----------
shutil.rmtree(R+'/ctrlpe-dados',ignore_errors=True)
cfg={'site_url':L,'central_url':'http://127.0.0.1:8088/loja.php','central_chave':K,'mp_public':'TEST-pk','mp_token':'mp-ok','mp_webhook_secret':WH,'melhorenvio_token':'me-ok','melhorenvio_sandbox':False,'contato':'oi@ctrlpe.com.br','whatsapp':'5541992151906','instagram':'ctrlpe','tiktok':'','cnpj':'','cupom_codigo':'PATINHO','cupom_pct':10,'pix_desconto':5,'max_parcelas':3,'mp_base':M,'me_base':M,'cripto':'b2'*32}
open(R+'/ctrlpe-config.php','w').write('<?php return '+json.dumps(cfg).replace('{','[').replace('}',']').replace('":','"=>').replace('false','false')+';')
get(M+'/_mock/reset')
# instalador (modo ajuste) testa as ligações
st,body,_=get(L+'/instalar.php');ok(st==200 and 'ajustar a loja' in body,'instalador abre em modo ajuste')
import urllib.parse
def inst(**kw):
  d={k:v for k,v in cfg.items() if isinstance(v,str)};d.update(senha=K,cupom_pct='10',pix_desconto='5',max_parcelas='3');d.update(kw)
  r=urllib.request.Request(L+'/instalar.php',data=urllib.parse.urlencode(d).encode(),headers={'Origin':L},method='POST');return urllib.request.urlopen(r).read().decode()
ok('Tudo certo' in inst(),'instalador confere Central + Mercado Pago e salva')
ok('não confere' in inst(senha='x'*64),'instalador recusa sem a chave atual')
ok('Central recusou' in inst(central_chave='f'*64),'instalador recusa chave errada da Central')
ok('recusou o Access Token' in inst(mp_token='ruim'),'instalador recusa token ruim do Mercado Pago')
# ---------- páginas ----------
st,h,hd=get(L+'/');ok(st==200 and 'Mini TV retrô' in h and 'Escondido' not in h,'início mostra produtos da Central (e esconde o marcado)')
ok('<instantânea>' not in h and 'Chaveiro câmera instantânea' in h,'sinais < > do nome são removidos')
csp=hd.get('Content-Security-Policy','');ok("'unsafe-inline'" not in csp and 'nonce-' in csp,'CSP sem inline na vitrine')
ok('"@type":"FAQPage"' in h and 'rel="canonical"' in h,'SEO: FAQ estruturado e canonical')
ok(h.count('class="card"')==12,'12 grupos (TV com 2 cores conta 1)')
st,h,_=get(L+'/produto/mini-tv-retro');ok(st==200 and '"@type":"Product"' in h and 'AggregateOffer' not in h or 'offerCount' in h,'página de produto com dados estruturados')
ok('Laranja' in h and 'Rosa' in h and 'Fica linda na estante' in h,'produto mostra cores e descrição da Central')
st,h,_=get(L+'/produto/mini-tv-retro?cor=tvl');ok('aria-current="true"><i class="c-f59a3c"></i>Laranja' in h,'trocar a cor pelo link')
st,h,_=get(L+'/categoria/decoracao');ok(st==200 and h.count('class="card"')==1 and 'Mini TV' in h,'categoria filtra')
st,_,_=get(L+'/produto/nao-existe');ok(st==404,'produto inexistente dá 404')
st,h,_=get(L+'/sitemap.xml');ok(st==200 and '/produto/mini-tv-retro' in h and '/categoria/setup' in h,'sitemap.xml')
st,h,_=get(L+'/robots.txt');ok('Sitemap:' in h and 'Disallow: /finalizar' in h,'robots.txt')
st,b,hd=get(L+'/foto/'+'t'*24+'.jpg');ok(st==200 and hd.get('Content-Type')=='image/jpeg' and 'immutable' in hd.get('Cache-Control',''),'foto vem da Central pela loja')
st,_,_=get(L+'/foto/'+'o'*24+'.jpg');ok(st==404,'foto de produto escondido não sai')
for p in ['/lib.php','/.htaccess','/ctrlpe-dados/loja.sqlite']: st,_,_=get(L+p);ok(st in (403,404),'bloqueado: '+p)
# ---------- API ----------
c,r=post(L+'/api.php?a=frete',{'cep':'01310100','itens':[{'id':'tvr','q':1}]});ok(c==200 and [o['nome'] for o in r['opcoes']]==['Correios PAC','Correios SEDEX'] and r['producao']==2,'frete calculado (PAC/SEDEX, pronta entrega 2 dias)')
c,r=post(L+'/api.php?a=frete',{'cep':'01310100','itens':[{'id':'chv','q':1}]});ok(r.get('producao')==5,'sob encomenda soma 5 dias')
c,r=post(L+'/api.php?a=frete',{'cep':'01310100','itens':[{'id':'tvr','q':1}]},{'Origin':'https://malvado.com'});ok(c==403,'outra origem bloqueada')
c,r=post(L+'/api.php?a=frete',{'cep':'01310100','itens':[{'id':'oculto','q':1}]});ok(c==409,'produto escondido não entra no carrinho')
cli={'nome':'Ana Teste','email':'ana@exemplo.com','tel':'(41) 99999-0000','cpf':'529.982.247-25','cep':'01310-100','rua':'Av. Paulista','numero':'1000','complemento':'','bairro':'Bela Vista','cidade':'São Paulo','uf':'SP'}
c,r=post(L+'/api.php?a=pagar',{'itens':[{'id':'tvr','q':1}],'cliente':{**cli,'cpf':'111.111.111-11'},'frete':1,'formData':{'payment_method_id':'pix'}});ok(c==400 and 'CPF' in r['erro'],'CPF inválido recusado')
c,r=post(L+'/api.php?a=pagar',{'itens':[{'id':'tvr','q':1}],'cliente':cli,'frete':99,'formData':{'payment_method_id':'pix'}});ok(c==409,'frete inventado recusado')
c,r=post(L+'/api.php?a=pagar',{'itens':[{'id':'tvr','q':1,'pu':0.01}],'cliente':cli,'frete':1,'formData':{'payment_method_id':'visa','token':'recusa0000','installments':1}});ok(c==200 and r['status']=='recusado','cartão recusado volta como recusado')
c,r=post(L+'/webhook.php?data.id=123&type=payment',{},{'x-signature':'ts=1,v1=abc','x-request-id':'r'});ok(c==401,'webhook com assinatura falsa recusado')
async def main():
  async with async_playwright() as p:
    b=await p.chromium.launch(executable_path='/opt/pw-browsers/chromium');probs=[]
    ctx=await b.new_context(viewport={'width':390,'height':844})
    await ctx.route('**/*fonts.g*',lambda r:r.abort())
    fake="""window.MercadoPago=function(pk){this.bricks=()=>({create:async(t,id,o)=>{window.__brick=o;const el=document.getElementById(id);el.innerHTML='<p id="brickAmt">'+o.initialization.amount+'</p><button type="button" id="fakeCard">cartão</button><button type="button" id="fakePix">pix</button><button type="button" id="fakeRec">recusado</button>';
      const go=fd=>o.callbacks.onSubmit({selectedPaymentMethod:'x',formData:fd}).catch(()=>{});
      el.querySelector('#fakeCard').onclick=()=>go({token:'tok123abcd',payment_method_id:'visa',installments:2,issuer_id:'25'});el.querySelector('#fakePix').onclick=()=>go({payment_method_id:'pix'});el.querySelector('#fakeRec').onclick=()=>go({token:'recusa0000',payment_method_id:'visa',installments:1});o.callbacks.onReady();return{unmount(){el.innerHTML=''}}}})}"""
    await ctx.route('https://sdk.mercadopago.com/**',lambda r:r.fulfill(status=200,content_type='application/javascript',body=fake))
    await ctx.route('https://viacep.com.br/**',lambda r:r.fulfill(status=200,content_type='application/json',body=json.dumps({'logradouro':'Avenida Paulista','bairro':'Bela Vista','localidade':'São Paulo','uf':'SP'})))
    pg=await ctx.new_page();pg.on('pageerror',lambda e:probs.append(str(e)));pg.on('console',lambda m:probs.append(m.text) if m.type=='error' else None)
    await pg.goto(L+'/');await pg.wait_for_selector('#grid')
    vis=await pg.eval_on_selector_all('#grid .card:not(.oculto)','e=>e.length');ok(vis==8,'mostra 8 e esconde o resto')
    await pg.click('#moreBtn');vis=await pg.eval_on_selector_all('#grid .card:not(.oculto)','e=>e.length');ok(vis==12,'setinha "ver mais" mostra o resto')
    sw=await pg.query_selector('[data-sw="tvl"]');await sw.click();ok('v'*24 in await pg.get_attribute('[data-g="mini-tv-retro"] .ph img','src'),'bolinha de cor troca a foto')
    await pg.click('[data-g="mini-tv-retro"] [data-add]');await pg.wait_for_selector('.drawer');await pg.click('[data-close].x')
    await pg.click('[data-g="chaveiro-camera-instantanea"] [data-add]');await pg.wait_for_selector('.drawer')
    await pg.fill('#cep','01310100');await pg.click('#cepF button');await pg.wait_for_selector('.drawer .fr label')
    ok(await pg.eval_on_selector_all('.drawer .fr label','e=>e.length')==2,'frete no carrinho')
    w=await pg.evaluate('document.documentElement.scrollWidth');ok(w<=390,'sem rolagem lateral no celular (%d)'%w)
    await pg.click('.drawer a.btn.k');await pg.wait_for_selector('#ckForm')
    f=pg.locator('#ckForm')
    for k,v in [('nome','Bia Compradora'),('email','bia@exemplo.com'),('tel','41988887777'),('cpf','52998224725'),('cep','01310100')]: await f.locator('[name=%s]'%k).fill(v)
    await pg.wait_for_selector('#ckFrete label');await pg.wait_for_timeout(300)
    ok(await f.locator('[name=rua]').input_value()=='Avenida Paulista','endereço preenchido pelo CEP')
    await f.locator('[name=numero]').fill('42');await pg.click('#ckIr');await pg.wait_for_selector('#fakeCard')
    brl=lambda t:float(re.sub(r'[^\d,]','',t).replace(',','.'))
    amt=float(await pg.inner_text('#brickAmt'));tot=brl(await pg.inner_text('#resumo .row.t span:last-child'));ok(abs(amt-tot)<0.001 and tot>79.8,'Mercado Pago recebe o total do resumo (%s)'%amt)
    await pg.click('#fakeRec');await pg.wait_for_selector('#pgErr:not([hidden])');ok('Saldo' in await pg.inner_text('#pgErr'),'cartão recusado mostra o motivo')
    await pg.click('#fakeCard');await pg.wait_for_url('**/pedido/*');await pg.wait_for_selector('.statu h1')
    ok(await pg.inner_text('.statu h1')=='pago!','cartão aprovado → página "pago!"')
    txt=await pg.inner_text('.statu');num=re.search(r'PED-\d+',txt);ok(bool(num),'número do pedido da Central aparece: %s'%(num.group(0) if num else '-'))
    pays=json.loads(get(M+'/_mock/all')[1]);card=[x for x in pays.values() if x['payment_method_id']=='visa' and x['status']=='approved'][0]
    ok(card['_req']['installments']==2 and card['_req']['payer']['identification']['number']=='52998224725','cartão: parcelas e CPF chegam no Mercado Pago')
    pd=doc('pedidos/site%d'%card['id']);ok(pd and pd['pag']=='Pago' and pd['total']==card['transaction_amount'] and pd['canal']=='Site','pedido caiu na Central com o mesmo total (%s)'%(pd and pd['total']))
    ok(pd and sorted(i['pid'] for i in pd['itens'])==['chv','tvl'] and 'Bia' in doc('clientes/'+pd['cliId'])['nome'],'itens e cliente certos na Central')
    ok(await pg.evaluate('localStorage.getItem("cp_cart")')=='[]','carrinho esvazia depois de pagar')
    # cupom + Pix
    await pg.goto(L+'/#cupom');await pg.fill('#newsZap','41977776666');await pg.check('#newsOk');await pg.click('#news button');await pg.wait_for_selector('.news .cp')
    ok(await pg.inner_text('.news .cp')=='PATINHO','cupom aparece na hora')
    ok(any('cupom do site' in x for x in sql("SELECT data FROM docs WHERE col='clientes' AND deleted=0").split('\n')),'WhatsApp vira cliente na Central')
    await pg.goto(L+'/produto/mini-tv-retro');await pg.click('#qMais');await pg.click('#addProd');await pg.wait_for_selector('.drawer');await pg.goto(L+'/finalizar');await pg.wait_for_selector('#resumo .row')
    ok('PATINHO' in await pg.inner_text('#resumo'),'cupom já vem aplicado no resumo')
    ok(await f.locator('[name=nome]').input_value()=='Bia Compradora' and await f.locator('[name=cpf]').input_value()=='','dados lembrados, menos o CPF')
    await f.locator('[name=cpf]').fill('52998224725');await pg.wait_for_selector('#ckFrete label');await pg.click('#ckIr');await pg.wait_for_selector('#fakePix');await pg.click('#fakePix')
    await pg.wait_for_url('**/pedido/*');ok(await pg.inner_text('.statu h1')=='paga o Pix' and await pg.is_visible('#pixCod'),'Pix mostra QR e copia e cola')
    pix=[x for x in json.loads(get(M+'/_mock/all')[1]).values() if x['payment_method_id']=='pix'][0]
    get(M+'/_mock/approved/%d'%pix['id'])
    ts=str(int(time.time()));rid='req-1';sig=hmac.new(WH.encode(),('id:%d;request-id:%s;ts:%s;'%(pix['id'],rid,ts)).encode(),hashlib.sha256).hexdigest()
    c,_=post(L+'/webhook.php?data.id=%d&type=payment'%pix['id'],{'type':'payment','data':{'id':str(pix['id'])}},{'x-signature':'ts=%s,v1=%s'%(ts,sig),'x-request-id':rid});ok(c==200,'aviso assinado do Mercado Pago aceito')
    for _ in range(40):
      try:
        if await pg.inner_text('.statu h1',timeout=1000)=='pago!':break
      except Exception: pass
      await pg.wait_for_timeout(500)
    ok(await pg.inner_text('.statu h1')=='pago!','página do Pix vira "pago!" sozinha')
    pd=doc('pedidos/site%d'%pix['id']);ok(pd and pd['forma']=='Pix' and 'cupom PATINHO' in pd['obs'],'pedido Pix na Central com cupom')
    esp=round(119.8-11.98-5.39+pd['frete'],2);ok(abs(pix['transaction_amount']-esp)<0.001 and abs(pd['total']-esp)<0.001,'Pix com cupom 10%% + 5%% (%s = %s)'%(pix['transaction_amount'],esp))
    c,r=post(L+'/api.php?a=pagar',{'itens':[{'id':'chv','q':1}],'cliente':{**cli,'cpf':'52998224725'},'frete':1,'cupom':'patinho','formData':{'payment_method_id':'pix'}});ok(c==422 and 'já foi usado' in r['erro'],'cupom não vale duas vezes no mesmo CPF')
    get(M+'/_mock/refunded/%d'%pix['id']);ts=str(int(time.time()));sig=hmac.new(WH.encode(),('id:%d;request-id:r2;ts:%s;'%(pix['id'],ts)).encode(),hashlib.sha256).hexdigest()
    post(L+'/webhook.php?data.id=%d&type=payment'%pix['id'],{},{'x-signature':'ts=%s,v1=%s'%(ts,sig),'x-request-id':'r2'});ok(doc('pedidos/site%d'%pix['id'])['pag']=='Estornado','estorno chega na Central')
    for w in (320,768,1280):
      await pg.set_viewport_size({'width':w,'height':900})
      for u in ['/','/produto/mini-tv-retro','/finalizar']:
        await pg.goto(L+u);await pg.wait_for_timeout(250);sw=await pg.evaluate('document.documentElement.scrollWidth');ok(sw<=w,'%s em %dpx sem rolagem lateral'%(u,w))
    await pg.set_viewport_size({'width':1280,'height':900});await pg.goto(L+'/');await pg.screenshot(path=os.environ.get('SHOT','/tmp')+'/loja-home.png',full_page=True)
    await pg.goto(L+'/produto/mini-tv-retro');await pg.screenshot(path=os.environ.get('SHOT','/tmp')+'/loja-produto.png')
    ok(not probs,'sem erros no navegador %s'%probs);await b.close()
asyncio.run(main())
print('\n%d falha(s)'%len(falhas));sys.exit(1 if falhas else 0)
