"use strict";
(()=>{
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const brl=v=>(+v).toLocaleString("pt-BR",{style:"currency",currency:"BRL"});
const D=JSON.parse($("#dados")?.textContent||"{}"),IT=D.itens||{},PIX=+D.pix||0,PARC=+D.parc||3;
const ls={get(k,d){try{const v=localStorage.getItem(k);return v==null?d:JSON.parse(v)}catch(e){return d}},set(k,v){try{localStorage.setItem(k,JSON.stringify(v))}catch(e){}},del(k){try{localStorage.removeItem(k)}catch(e){}}};
let cart=ls.get("cp_cart",[]).filter(i=>IT[i.id]&&i.q>0).map(i=>({id:i.id,q:Math.min(20,i.q|0)}));
let fr=ls.get("cp_frete",null);
const so=s=>String(s||"").replace(/\D/g,"");
async function api(a,body){const r=await fetch("/api.php?a="+a,body?{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(body)}:{});let d={};try{d=await r.json()}catch(e){}if(!r.ok)throw new Error(d.erro||"Não deu certo. Tenta de novo.");return d}
const toast=t=>{const e=$("#toast");if(!e)return;e.textContent=t;e.hidden=false;clearTimeout(toast.t);toast.t=setTimeout(()=>e.hidden=true,2600)};
const sub=()=>cart.reduce((a,i)=>a+IT[i.id].p*i.q,0);
const cupom=()=>ls.get("cp_cupom",null);
function saveC(){ls.set("cp_cart",cart);const n=cart.reduce((a,i)=>a+i.q,0);$("#cartN")&&($("#cartN").textContent=n||"");if(fr&&fr.k!==chave())fr=null,ls.del("cp_frete")}
const chave=()=>cart.map(i=>i.id+"x"+i.q).join(",");
function add(id,q=1){if(!IT[id])return;const f=cart.find(i=>i.id===id);f?f.q=Math.min(20,f.q+q):cart.push({id,q});saveC();toast("foi pro carrinho! 🦆");openCart()}
function close(){$("#layer").innerHTML="";document.body.classList.remove("trava")}
function shell(inner){$("#layer").innerHTML=`<div class="veil" data-close></div>${inner}`;const f=$("#layer button");f&&f.focus()}
function linhas(edit){return cart.map(i=>{const p=IT[i.id];return`<div class="line"><img src="${esc(p.f)}" alt=""><div><b>${esc(p.n)}</b><small>${p.c?"cor: "+esc(p.c)+" · ":""}${p.r?"pronta entrega":"sob encomenda"}</small>${edit?`<span class="qty"><button type="button" data-q="${esc(i.id)}" data-d="-1" aria-label="menos">−</button><span>${i.q}</span><button type="button" data-q="${esc(i.id)}" data-d="1" aria-label="mais">+</button></span> <button type="button" class="rm" data-rm="${esc(i.id)}">remover</button>`:`<small>${i.q}×</small>`}</div><b>${brl(p.p*i.q)}</b></div>`}).join("")}
function opcoes(op,sel,nome){return op.map(o=>`<label><input type="radio" name="${nome}" value="${o.id}"${o.id===sel?" checked":""}><span><b>${esc(o.nome)}</b> · chega em até ${o.dias_total} dias úteis</span><b>${brl(o.preco)}</b></label>`).join("")}
function openCart(){const s=sub(),fo=fr&&fr.op?.find(o=>o.id===fr.id),fv=fo?fo.preco:0;
 shell(`<aside class="drawer" role="dialog" aria-label="carrinho"><div class="bar p"><span class="px">carrinho</span><button type="button" class="x" data-close aria-label="fechar">✕</button></div><div class="dbody">${cart.length?linhas(true):`<div class="empty"><img src="/assets/logo.webp" alt=""><p><b>seu carrinho tá mais vazio que a geladeira da república.</b></p><a class="btn" href="/loja">ver a loja</a></div>`}</div>${cart.length?`<div class="dfoot"><label for="cep"><b>calcule o frete</b></label><form class="cep" id="cepF"><input id="cep" inputmode="numeric" maxlength="9" placeholder="00000-000" value="${esc(fr?.cep||ls.get("cp_cep",""))}" aria-label="CEP"><button>calcular</button></form>${fr&&fr.op?`<div class="fr">${opcoes(fr.op,fr.id,"fr")}</div>`:""}<div class="row"><span>subtotal</span><b>${brl(s)}</b></div><div class="row"><span>frete</span><b>${fo?brl(fv):"—"}</b></div><div class="row t"><span>total</span><span>${brl(s+fv)}</span></div><small class="mut">ou ${brl(s*(1-PIX/100)+fv)} no Pix · até ${PARC}x no cartão</small><a class="btn k" href="/finalizar">finalizar compra</a></div>`:""}</aside>`)}
async function cotar(cep,alvo,nome){alvo.innerHTML='<p class="mut">calculando o frete…</p>';try{const r=await api("frete",{cep,itens:cart});fr={k:chave(),cep:cep.slice(0,5)+"-"+cep.slice(5),op:r.opcoes,id:fr?.id&&r.opcoes.some(o=>o.id===fr.id)?fr.id:r.opcoes[0].id};ls.set("cp_frete",fr);ls.set("cp_cep",fr.cep);return true}catch(e){alvo.innerHTML=`<p class="err">${esc(e.message)}</p>`;fr=null;ls.del("cp_frete");return false}}

/* vitrine */
function vitrine(){const g=$("#grid");if(!g)return;let shown=8,cat="";
 const draw=()=>{const cs=$$(".card",g).filter(c=>!cat||c.dataset.c===cat);$$(".card",g).forEach(c=>c.classList.add("oculto"));cs.slice(0,shown).forEach(c=>c.classList.remove("oculto"));$("#cnt")&&($("#cnt").textContent=cs.length+(cs.length===1?" produto":" produtos"));const r=cs.length-shown;$("#more").innerHTML=r>0?`<button type="button" class="mb" id="moreBtn"><svg viewBox="0 0 24 24" fill="none" stroke="#111" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v15M5 12l7 7 7-7"/></svg><span>ver mais produtos (${r})</span></button>`:"";$$("[data-chip]").forEach(b=>b.setAttribute("aria-pressed",b.dataset.chip===cat))};
 vitrine.more=()=>{shown+=8;draw()};vitrine.chip=c=>{cat=c;shown=8;draw()};draw()}
function swatch(b){const id=b.dataset.sw,p=IT[id],card=b.closest(".card");if(!p||!card)return;$$("[data-sw]",card).forEach(x=>x.setAttribute("aria-pressed",x===b));const im=$(".ph img",card);im.src=p.f;im.alt=p.n+(p.c?" "+p.c:"")+" impresso em 3D";$(".pr b",card).textContent=brl(p.p);$(".pr small",card).textContent=brl(p.p*(1-PIX/100))+" no Pix";$("[data-add]",card).dataset.add=id;$$("a",card).forEach(a=>a.href=a.pathname+"?cor="+encodeURIComponent(id))}

/* finalizar */
const CK={};
function cpfOk(c){c=so(c);if(c.length!==11||/^(\d)\1{10}$/.test(c))return false;for(let t=9;t<11;t++){let s=0;for(let i=0;i<t;i++)s+=+c[i]*(t+1-i);if(+c[t]!==((10*s)%11)%10)return false}return true}
function resumo(){const r=$("#resumo");if(!r)return;if(!cart.length){r.innerHTML='<p><b>Seu carrinho está vazio.</b></p><a class="btn" href="/loja">ver a loja</a>';$("#ckForm")?.classList.add("carregando");return}
 const s=sub(),cp=cupom(),dc=cp?Math.round(s*cp.pct)/100:0,fo=fr&&fr.op?.find(o=>o.id===fr.id),fv=fo?fo.preco:0,base=s-dc,pix=Math.round(base*(1-PIX/100)*100)/100+fv;CK.total=Math.round((base+fv)*100)/100;
 r.innerHTML=`<b>seu pedido</b>${linhas(false)}<div class="row"><span>subtotal</span><b>${brl(s)}</b></div>${cp?`<div class="row"><span>cupom ${esc(cp.codigo)} (${cp.pct}%) <button type="button" class="rm" id="cpRm">tirar</button></span><b>− ${brl(dc)}</b></div>`:`<form class="cupomrow" id="cpF"><input id="cpIn" placeholder="cupom de desconto" aria-label="cupom de desconto" autocapitalize="characters"><button>usar</button></form>`}<div class="row"><span>frete${fo?" · "+esc(fo.nome):""}</span><b>${fo?brl(fv):"—"}</b></div><div class="row t"><span>total</span><span>${brl(CK.total)}</span></div><small class="mut">no Pix: <b>${brl(pix)}</b> (${PIX}% off) · cartão em até ${PARC}x</small><a class="rm" href="/loja">continuar comprando</a>`}
function dadosForm(){const f=$("#ckForm"),o={};$$("input",f).forEach(i=>{if(i.name&&i.type!=="radio")o[i.name]=i.value.trim()});o.uf=o.uf.toUpperCase();return o}
function erro(id,m){const e=$(id);e.textContent=m;e.hidden=!m}
async function viaCep(cep){try{const r=await fetch("https://viacep.com.br/ws/"+cep+"/json/");const d=await r.json();if(d.erro)return;const f=$("#ckForm");for(const[k,v]of[["rua",d.logradouro],["bairro",d.bairro],["cidade",d.localidade],["uf",d.uf]])if(v&&!f.elements[k].value)f.elements[k].value=v;(f.elements.rua.value?f.elements.numero:f.elements.rua).focus()}catch(e){}}
async function cepCk(){const f=$("#ckForm"),cep=so(f.elements.cep.value);if(!cart.length||cep.length!==8||CK.cep===cep)return;CK.cep=cep;viaCep(cep);const box=$("#ckFrete");if(await cotar(cep,box,"ckfr")){box.innerHTML=opcoes(fr.op,fr.id,"ckfr")}resumo()}
function finalizar(){const f=$("#ckForm");if(!f)return;resumo();const c=ls.get("cp_cli",{});for(const k in c)if(f.elements[k]&&!f.elements[k].value)f.elements[k].value=c[k];if(!f.elements.cep.value&&ls.get("cp_cep",""))f.elements.cep.value=ls.get("cp_cep","");if(so(f.elements.cep.value).length===8)cepCk()}
async function irPagar(){const f=$("#ckForm"),o=dadosForm();erro("#ckErr","");
 const falta=[["nome",o.nome.split(" ").filter(Boolean).length>=2,"Coloca seu nome completo."],["email",/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(o.email),"Confere o e-mail."],["tel",so(o.tel).length>=10,"Coloca o celular com DDD."],["cpf",cpfOk(o.cpf),"CPF inválido."],["cep",so(o.cep).length===8,"CEP precisa ter 8 números."],["rua",o.rua,"Coloca a rua."],["numero",o.numero,"Coloca o número."],["bairro",o.bairro,"Coloca o bairro."],["cidade",o.cidade,"Coloca a cidade."],["uf",/^[A-Z]{2}$/.test(o.uf),"Coloca o estado (ex.: PR)."]].find(x=>!x[1]);
 if(falta){erro("#ckErr",falta[2]);f.elements[falta[0]].focus();return}
 if(!fr||!fr.op||fr.cep.replace("-","")!==so(o.cep)){erro("#ckErr","Espera o frete aparecer e escolhe uma opção.");return}
 if(!cart.length)return;const{cpf,...guarda}=o;ls.set("cp_cli",guarda);CK.cli=o;
 f.hidden=true;$("#ckPag").hidden=false;$("#ckPag").scrollIntoView({behavior:"smooth"});resumo();await brick(o)}
async function brick(o){const box=$("#mpBrick"),pk=$("#ck").dataset.pk;erro("#pgErr","");
 if(!window.MercadoPago||!pk){erro("#pgErr","O pagamento não carregou. Confere a internet e recarrega a página.");return}
 try{CK.ctrl&&await CK.ctrl.unmount()}catch(e){}box.innerHTML="";
 const mp=new MercadoPago(pk,{locale:"pt-BR"}),[nome,...sob]=o.nome.split(" ");
 CK.ctrl=await mp.bricks().create("payment","mpBrick",{initialization:{amount:CK.total,payer:{email:o.email,firstName:nome,lastName:sob.join(" "),identification:{type:"CPF",number:so(o.cpf)}}},
  customization:{paymentMethods:{creditCard:"all",bankTransfer:"all",maxInstallments:PARC},visual:{hidePaymentButton:false}},
  callbacks:{onReady(){},onError(e){console.error(e)},onSubmit:({formData})=>pagar(formData)}})}
async function pagar(formData){erro("#pgErr","");const cp=cupom();
 try{const r=await api("pagar",{itens:cart,cliente:CK.cli,frete:fr.id,cupom:cp?cp.codigo:"",formData});
  if(r.status==="recusado"||r.status==="cancelado"){erro("#pgErr",(r.motivo||"O pagamento não foi aprovado.")+" Tenta de novo ou escolhe o Pix.");throw new Error("recusado")}
  cart=[];saveC();ls.del("cp_frete");ls.del("cp_cupom");location.href="/pedido/"+r.ref}
 catch(e){if(e.message!=="recusado")erro("#pgErr",e.message);throw e}}

/* pedido */
function pedido(){const p=$("#pedido");if(!p)return;if(p.dataset.st==="aprovado"){cart=[];saveC()}if(!["pendente","novo"].includes(p.dataset.st))return;let n=0;
 const t=setInterval(async()=>{if(++n>450){clearInterval(t);return}if(document.hidden)return;try{const r=await api("status&ref="+encodeURIComponent(p.dataset.ref));if(r.status!==p.dataset.st){clearInterval(t);location.reload()}}catch(e){}},4000)}

/* eventos */
document.addEventListener("click",e=>{const t=e.target.closest("button,a");if(!t)return;const d=t.dataset;
 if(d.add){e.preventDefault();add(d.add,+(d.qtd||1));return}
 if(d.sw){swatch(t);return}
 if(d.chip!==undefined){vitrine.chip(d.chip);return}
 if(t.id==="moreBtn"){vitrine.more();return}
 if(d.q){const i=cart.find(x=>x.id===d.q);if(i){i.q+=+d.d;if(i.q<1)cart=cart.filter(x=>x!==i);if(i.q>20)i.q=20}saveC();openCart();return}
 if(d.rm){cart=cart.filter(x=>x.id!==d.rm);saveC();openCart();return}
 if(d.foto){$("#fotoMain").src=d.foto;$$("#thumbs button").forEach(x=>x.setAttribute("aria-pressed",x===t));return}
 if(t.id==="qMenos"||t.id==="qMais"){const n=Math.max(1,Math.min(20,+$("#qN").textContent+(t.id==="qMais"?1:-1)));$("#qN").textContent=n;$("#addProd").dataset.qtd=n;return}
 if(t.id==="cartBtn"){openCart();return}
 if(t.id==="zapBtn"){$("#zapbox").hidden=!$("#zapbox").hidden;return}
 if(t.id==="zapX"){$("#zapbox").hidden=true;ls.set("cp_zap",1);return}
 if(t.id==="copyCp"||t.id==="copyPix"){const v=t.id==="copyPix"?$("#pixCod").value:t.dataset.v;navigator.clipboard?.writeText(v).then(()=>toast("copiado!"),()=>{toast("não consegui copiar, seleciona e copia")});return}
 if(t.id==="cpRm"){ls.del("cp_cupom");resumo();return}
 if(t.id==="ckVoltar"){$("#ckPag").hidden=true;$("#ckForm").hidden=false;try{CK.ctrl&&CK.ctrl.unmount()}catch(x){}CK.ctrl=null;return}
 if(d.close!==undefined){close();return}
});
document.addEventListener("click",e=>{if(e.target.matches(".veil"))close()});
document.addEventListener("change",async e=>{const t=e.target;
 if(t.name==="fr"||t.name==="ckfr"){fr.id=+t.value;ls.set("cp_frete",fr);t.name==="fr"?openCart():resumo()}
 if(t.form?.id==="ckForm"&&t.name==="cep")cepCk()});
document.addEventListener("submit",async e=>{const f=e.target;if(!["cepF","news","cpF","ckForm"].includes(f.id))return;e.preventDefault();
 if(f.id==="cepF"){const v=so($("#cep").value);if(v.length!==8){toast("CEP precisa ter 8 números");return}const b=$("button",f);b.disabled=true;await cotar(v,$(".dbody")?document.createElement("div"):f,"fr");b.disabled=false;if(!fr)toast("Não consegui calcular o frete pra esse CEP");openCart();return}
 if(f.id==="cpF"){try{const r=await api("cupom",{codigo:$("#cpIn").value.trim()});ls.set("cp_cupom",{codigo:r.codigo,pct:r.pct});toast("cupom aplicado!")}catch(x){toast(x.message)}resumo();return}
 if(f.id==="ckForm"){irPagar();return}
 if(f.id==="news"){const z=so($("#newsZap").value);if(z.length<10||z.length>11){toast("coloca o número com DDD");return}if(!$("#newsOk").checked){toast("marca a caixinha pra receber o cupom");return}
  try{const r=await api("lead",{tel:z,aceite:true});f.innerHTML=`<div class="ok"><b>prontinho! seu cupom de ${esc(r.pct)}%:</b><div class="cod"><span class="cp">${esc(r.cupom)}</span><button type="button" class="btn k" id="copyCp" data-v="${esc(r.cupom)}">copiar cupom</button></div><small>Usa na hora de finalizar a compra, na primeira compra.</small></div>`;ls.set("cp_cupom",{codigo:r.cupom,pct:+r.pct})}catch(x){toast(x.message)}}
});
document.addEventListener("input",e=>{const t=e.target,v=so(t.value);
 if(t.id==="newsZap"||t.name==="tel"){const x=v.slice(0,11);t.value=x.length>6?`(${x.slice(0,2)}) ${x.slice(2,x.length-4)}-${x.slice(-4)}`:x.length>2?`(${x.slice(0,2)}) ${x.slice(2)}`:x}
 else if(t.id==="cep"||t.name==="cep"){const x=v.slice(0,8);t.value=x.length>5?x.slice(0,5)+"-"+x.slice(5):x;if(t.name==="cep"&&x.length===8)cepCk()}
 else if(t.name==="cpf"){const x=v.slice(0,11);t.value=x.replace(/(\d{3})(\d)/,"$1.$2").replace(/(\d{3})(\d)/,"$1.$2").replace(/(\d{3})(\d{1,2})$/,"$1-$2")}});
document.addEventListener("keydown",e=>{if(e.key==="Escape")close()});
saveC();vitrine();finalizar();pedido();
if(!ls.get("cp_zap",0)&&!$("#ck"))setTimeout(()=>{if(!$(".drawer"))$("#zapbox").hidden=false},9000);
})();
