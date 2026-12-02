# Loja ctrl pê ↔ Central da Fábrica 3D: como os dois vão conversar

## O que a gente quer
1. **Produto cadastrado na Central aparece sozinho na loja**, com foto, preço, cores e estoque.
2. **Pedido pago na loja (Mercado Pago) cai sozinho em Pedidos da Central**, com cliente, itens, frete e status "Pago".
3. **Frete calculado pelo CEP.**

## O que tem hoje na Central (lido do código do Loja-3d)
- PHP 8.2 + MySQL na Hostinger (`central.dudamello.com.br`). Tudo fica numa tabela `docs`: cada registro é um JSON com caminho `colecao/id` (`produtos/abc`, `pedidos/xyz`, `clientes/...`).
- **Produto:** `nome, colecao, descricao, dimensoes, peso, preco, fotos[], tipo (produto|kit|insumo), grupo + corNome + corHex` (as cores são produtos irmãos do mesmo grupo), `est {pronto, reservado, defeito, expo}`, `excluido`.
- **Pedido:** `numero (PED-…), cliId, data, canal ('Site' já existe), status (Confirmado → Em produção → Pronto → Embalado → Enviado → Entregue), pag (Pendente|Pago), forma, frete, desconto, itens [{pid, q, pu, cu, res}], total, pagoEm`.
- **Cliente:** `nome, tel, email, insta, end, cidade, uf, cep`.
- As fotos são privadas (só abrem com login) e não existe nenhuma entrada pública. Todo acesso hoje exige login de alguém da equipe.

## Como vai funcionar

```
  cliente ──► LOJA (ctrlpe.com.br, PHP)                         CENTRAL (central.dudamello.com.br)
              │  catálogo  ◄──── GET  /loja.php?a=catalogo ───── lê `produtos` publicáveis (só leitura)
              │  fotos     ◄──── GET  /loja.php?a=foto&id=… ──── só foto de produto publicado
              │  frete     ───►  Melhor Envio (CEP + peso/medidas)
              │  pagamento ───►  Mercado Pago (Pix / cartão, dentro do site)
              │                       │ aviso "pago" (webhook)
              │  ◄────────────────────┘ confere o pagamento direto no Mercado Pago
              └─ pedido pago ─► POST /loja.php?a=pedido (assinado com chave secreta) ─► cria `clientes` + `pedidos`
```

### 1. Arquivo novo na Central: `loja.php`
Uma porta pequena e separada do `api.php`, que **não usa login da equipe** e só faz três coisas:
- **`catalogo`** (pública): devolve só os campos que o site precisa dos produtos que podem aparecer. Nunca devolve custo, filamento, margem, investidor nem estoque exato, só "pronto pra envio" ou "sob encomenda".
- **`foto`** (pública): entrega a foto **só** se ela for de um produto publicado. As outras fotos continuam privadas.
- **`pedido`** (fechada): só aceita chamada assinada com uma chave secreta (HMAC) que só a loja conhece. Cria o cliente (ou reaproveita, pelo e-mail) e o pedido com `canal: 'Site'`, `pag: 'Pago'`, `status: 'Confirmado'`, `forma: 'Pix'|'Cartão'`, `frete`, `mpId` (id do pagamento) e número `PED-…`. Se o mesmo pagamento chegar duas vezes, **não duplica**.

O pedido é gravado com o mesmo `seq` que a Central já usa. Assim ele aparece na tela de quem estiver com a Central aberta em até 2,5 s, igual a um pedido digitado à mão.

### Fotos: a Central manda, o site só mostra
- O site **não guarda cópia** de foto nenhuma. Cada foto vem da Central na hora (`loja.php?a=foto&id=…`), pelo campo `fotos` do produto.
- Trocar a foto na Central gera um arquivo novo com outro id. Assim o endereço da foto no site muda junto, e nenhum navegador nem o Google fica preso na foto antiga. A foto pode ficar em cache por bastante tempo sem risco.
- Vale também para a ordem das fotos (a 1ª da Central é a capa da loja), para fotos por cor (cada cor é um produto irmão com fotos próprias) e para foto apagada, que some do site.
- O catálogo do site é relido da Central a cada 1 minuto. Trocou a foto: em até 1 minuto ela aparece na loja.
- Teste obrigatório antes de publicar: trocar, reordenar e apagar a foto de um produto na Central e conferir a loja.

### 2. Quando um produto aparece na loja (regra automática)
Aparece se: `tipo` é produto ou kit · tem **preço** · tem pelo menos **1 foto** · não está na Lixeira.
Para segurar um produto fora do site, entra um campo novo **"Esconder da loja"** na ficha do produto. É o único campo novo obrigatório; o "categoria do site" é opcional.
Insumos (cartinha, adesivo, embalagem) nunca aparecem.

### 3. Reserva de estoque do pedido do site
Na Central, a reserva ("tem pronto? então reserva; se não tem, gera ordem de produção") roda no navegador da equipe (`pedidoTransicao`). O pedido do site chega marcado como **`novoSite: true`**. Quando alguém abre a Central, ela roda a mesma rotina de um pedido novo: reserva o que tiver pronto, sugere gerar as ordens do resto e mostra o aviso **"🛒 pedido novo do site"** (com som, igual ao chat).

### 4. Mercado Pago
- **Payment Brick:** o formulário de pagamento do próprio Mercado Pago aparece **dentro** do nosso checkout, com Pix (QR code) e cartão. O número do cartão vai direto para o Mercado Pago e nunca passa pelo nosso servidor.
- O pedido **só vai para a Central depois que a loja confirma o pagamento com o próprio Mercado Pago**, usando a chave dela. Um aviso falso não cria pedido.
- Pix que não for pago expira em 30 min. Estorno ou chargeback muda o pedido na Central para `pag: 'Estornado'`.

### 5. Frete (Melhor Envio)
- Calcula Correios (PAC/SEDEX) e transportadoras pelo **CEP + peso e medidas** do carrinho, que vêm de `peso` e `dimensoes` da Central (mais a caixa, que é uma configuração).
- O cliente escolhe o frete e o valor vai junto no pedido (`frete`). Depois dá para gerar a etiqueta pelo Melhor Envio.
- Produto sem peso ou medidas usa um padrão, mas o certo é preencher na Central.
- **Origem:** Curitiba/PR. A postagem é na agência dos Correios do bairro Seminário, ao lado da Daju. No Melhor Envio, escolher "postar em agência dos Correios" e usar o CEP do endereço de envio de vocês como origem (confirmar o CEP).

### 5b. Cupom pelo WhatsApp
- No fim da página, a pessoa deixa o WhatsApp com DDD e o cupom (10% na primeira compra) aparece na hora.
- O número vai para a Central como cliente com origem "cupom do site", para vocês mandarem novidades. Tem aviso de consentimento (LGPD) e quem pedir sai da lista.
- O cupom vale **uma vez por CPF/WhatsApp**, e quem confere é o servidor na hora do pagamento.

### 6. Segurança (mesmo nível da Central e da Caverna)
CSP sem inline, todo texto passa por `esc()`, carrinho validado no servidor (**o preço sempre vem da Central, nunca do navegador**), limite de tentativas, chaves do Mercado Pago, Melhor Envio e HMAC guardadas fora da pasta do site, CPF do cliente não fica no site (só no Mercado Pago, que exige).

## Mudanças na Central (repositório Loja-3d)
1. `hostinger/loja.php`: novo (catálogo, foto, pedido).
2. Ficha do produto: campo "Esconder da loja" (e, se quiserem, "categoria do site").
3. Pedidos: tratar `novoSite` (reserva + aviso) e mostrar o id do Mercado Pago.
4. Configurações: chave secreta da loja (gerada uma vez) e endereço da loja.
5. Testes: os 76 ataques continuam passando, e entram ataques novos contra o `loja.php`.

## O que eu preciso
- [ ] **Domínio da loja** (ex.: `ctrlpe.com.br`). A conta da Hostinger ligada aqui só mostra `cavernaescalada.com.br`. A Central (`dudamello.com.br`) está em outra conta? Se estiver, tudo bem: os dois conversam pela internet, não precisam estar na mesma conta.
- [ ] Conta **Mercado Pago** de vendedor: Public Key + Access Token. Vou pedir por um formulário seguro, **nunca** pelo chat.
- [ ] Conta **Melhor Envio**: token e CEP de onde sai o pacote.
- [ ] Tamanho e peso da caixa padrão.
- [ ] O design.
