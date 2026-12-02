# ctrl pê — copy e SEO do site de vendas

> Loja online de **objetos Y2K impressos em 3D** (decoração, mesa/setup, beleza, chaveiros, games), entrega para todo o Brasil, público estudante, carrinho + Mercado Pago.
> Baseado no logo do pato e no catálogo real da Central (`catalogo/modelos.json`, 68 modelos).
> Itens entre **[colchetes]** só vocês sabem (preço, prazo, cupom). Não inventei números nem depoimentos.

---

## 1. Marca

| | |
|---|---|
| **Mascote** | Pato verde-limão com cara de sono e deboche, segurando a tecla "ctrl pê". Sugestão de nome: **Pê**. |
| **Cores** | Verde-limão neon (~`#A8F20A`), rosa-choque (~`#FF2DB4`, ondas em `#FF5CC0`), preto do contorno. Os tons pastel dos produtos (rosa, lilás, azul-bebê) entram nas fotos. |
| **Letra** | Minúscula, grossa e arredondada. Títulos sempre em caixa baixa. |
| **Conceito** | **Nostalgia de computador e de quarto dos anos 2000.** O nome é um atalho de teclado, e o catálogo já fala essa língua: keycaps, clipe assistente, mini TV, celular flip, fita cassete, iPod. "ctrl pê" = imprimir aquilo que estava salvo na memória. |
| **Tom de voz** | Amiga da faculdade com o quarto mais bonito do grupo. Irônica com a vida de estudante (aluguel, provas, quarto pequeno), carinhosa com o cliente. Frases curtas, gírias leves, sem "soluções inovadoras". |

**Promessa:** objetos Y2K impressos em 3D que deixam o quarto, a mesa e a bolsa com a sua cara, por preço de estudante e com entrega em todo o Brasil.

**Slogans para testar:**
- "imprima a sua vibe."
- "nostalgia, agora em 3D."
- "seu quarto, versão 2003."
- "deu ctrl pê, virou objeto."

---

## 2. Palavras-chave

> Escolhidas por intenção de compra, porque não tenho ferramenta de volume conectada. Depois do lançamento, confirmar no Search Console.
> ⚠️ **Não usar nomes de marca de terceiros no SEO** (Sanrio, Ghibli, Office, PlayStation, iPod, Carmed, TDK, Meninas Malvadas). Isso dá problema de marca registrada e pode derrubar anúncio. Nos títulos, descreva o objeto: "keycap de melodia rosa", "capa para console".

| Página | Palavra-chave foco | Variações no texto |
|---|---|---|
| Home | **decoração y2k** | objetos y2k, impressão 3D, decoração aesthetic, presentes aesthetic, loja y2k online |
| Quarto | decoração de quarto aesthetic | prateleira ondulada, espelho de tomada decorado, quadro de parede y2k, decoração anos 2000 |
| Mesa e setup | setup aesthetic | suporte de notebook vertical, suporte de headphone, suporte de celular, keycaps fofas |
| Beleza | porta maquiagem aesthetic | porta batom, organizador de maquiagem, porta escova de dente com laço |
| Chaveiros e acessórios | chaveiro y2k | chaveiro câmera instantânea, chaveiro abridor de lata, brinco fita cassete, porta gloss chaveiro |
| Games | keycaps fofas | keycap personalizada, painel de console, decoração gamer aesthetic |
| Presentes | presente aesthetic | presente para amiga, presente criativo até R$ [50], kit presente y2k |

**Regra:** cada página tem **uma** palavra-chave principal no título SEO, no H1, na URL, no primeiro parágrafo e no alt da primeira foto.

---

## 3. Mapa do site

```
/                                 home
/loja                             todos os produtos (filtros: coleção, cor, preço)
/loja/quarto                      categoria
/loja/mesa-e-setup
/loja/beleza
/loja/chaveiros-e-acessorios
/loja/games
/presentes                        página de vitrine (curadoria + faixa de preço)
/produto/{nome}                   página de produto
/colecao/lacos                    coleções da Central viram páginas sozinhas
/como-funciona
/duvidas
/carrinho  /checkout  /pedido/{n}
/sobre
```

Produtos, fotos, preços, cores e coleções vêm **da Central** (ver `docs/integracao.md`). As categorias acima são um agrupamento para o site. Sugiro um campo "categoria do site" na ficha do produto.

---

## 4. Home

**Título SEO:** `Decoração Y2K e objetos aesthetic impressos em 3D | ctrl pê`
**Meta description:** `Prateleiras, keycaps, porta-maquiagem e chaveiros Y2K impressos em 3D. Cores pastel, preço de estudante e entrega para todo o Brasil.`

### Faixa do topo
`frete pra todo o brasil · [cupom de primeira compra]`

### Hero
- **H1:** decoração y2k impressa em 3D
- **Subtítulo:** Objetos com cara de anos 2000 pro seu quarto, sua mesa e sua bolsa. Escolhe a cor, paga no site e recebe em casa.
- **Botão principal:** ver a loja
- **Botão secundário:** ideias de presente
- **Balão do pato:** "relaxa. eu imprimo."

### Faixa de confiança
- **entrega pro brasil todo**, com rastreio
- **pix ou cartão** pelo Mercado Pago
- **você escolhe a cor**: cada peça tem várias combinações
- **feito sob demanda**: produção em [X] dias úteis + frete

### Categorias
- **H2:** escolhe por onde começar
- **quarto**: prateleiras, espelhos de tomada e quadros pra parede deixar de ser só parede.
- **mesa e setup**: suporte de notebook, de fone e de celular. A mesa de estudo agradece.
- **beleza**: porta-batom, porta-maquiagem e a linha laços. Bancada organizada e fofa.
- **chaveiros e acessórios**: chaveiros que fazem alguma coisa (abrem lata, guardam gloss) e brincos de fita cassete.
- **games**: keycaps fofas e painéis pro console.

### Mais vendidos (automático, a partir dos pedidos da Central)
- **H2:** os queridinhos
- Card: foto · nome · bolinhas das cores disponíveis · preço · **colocar no carrinho**

### Bloco "nostalgia"
- **H2:** saudade de um tempo que você nem viveu direito
- Texto: Fita cassete, celular de flip, TV de antena, o clipe que aparecia pra ajudar no trabalho da escola. A gente pegou a estética dos anos 2000 e imprimiu em 3D, camada por camada, em cores pastel. Fica lindo no quarto, na mesa e no seu feed.

### Como funciona
- **H2:** como sua peça chega até você
1. **escolhe** o objeto e a cor.
2. **paga** com Pix ou cartão, sem precisar chamar ninguém no direct.
3. **a gente imprime**: o pedido entra direto na nossa fila de produção.
4. **chega em casa**, com código de rastreio no seu e-mail.

### Bloco estudante
- **H2:** feito pra quem mora em quarto de 9 m²
- Texto: Quarto pequeno, república, kitnet, mesa dividida com a impressora da faculdade. Nossos objetos são pequenos, leves e úteis, e cabem no orçamento de quem ainda depende do vale-refeição. [Cupom estudante: X]
- Botão: **ver até R$ [50]**

### Presentes
- **H2:** presente que ninguém mais vai dar igual
- Texto: Chaveiro, keycap ou porta-batom na cor favorita de quem vai ganhar. Original, barato e com cara de que você pensou nisso há semanas.
- Botão: **ideias de presente**

### Prova social
- **H2:** quem comprou, postou
- [Fotos de clientes do Instagram e depoimentos reais. Enquanto não tiver: o feed do Instagram.]

### Dúvidas (5 da FAQ)

### Chamada final
- **H2:** bora dar ctrl pê no seu quarto?
- Botão: **ver a loja**

### Rodapé
Categorias · Como funciona · Dúvidas · Trocas e devoluções · Privacidade · Termos · Instagram · TikTok · e-mail · **CNPJ** [obrigatório em loja online] · selo Mercado Pago.

---

## 5. Categorias

Cada uma tem um texto curto em cima, para a pessoa, e um texto mais longo depois dos produtos, para o Google.

### Quarto
- **Título SEO:** `Decoração de quarto aesthetic e Y2K | ctrl pê`
- **Meta:** `Prateleiras onduladas, espelhos de tomada, quadros e mini TV retrô impressos em 3D. Escolha a cor e receba em todo o Brasil.`
- **H1:** decoração de quarto aesthetic
- **Topo:** Pequenas mudanças, quarto novo. Começa pelo espelho da tomada, a gente sabe que você já reparou nele.
- **Rodapé SEO (H2):** como montar um quarto y2k com pouco espaço · prateleira ondulada: onde colocar · espelho de tomada: confira o padrão antes de comprar *(4×2 brasileiro × modelo americano: isso evita devolução)*

### Mesa e setup
- **Título SEO:** `Setup aesthetic: suportes e acessórios de mesa | ctrl pê`
- **H1:** acessórios para um setup aesthetic
- **Topo:** Notebook em pé, fone no lugar, celular à vista. Mais espaço pra estudar (ou fingir).
- **Rodapé SEO (H2):** suporte de notebook vertical: como escolher o tamanho *(medir a espessura do notebook fechado e escolher o vão de 13 a 25 mm)* · keycaps fofas: servem no meu teclado? *(encaixe MX)*

### Beleza
- **Título SEO:** `Porta-maquiagem e porta-batom aesthetic | ctrl pê`
- **H1:** organizadores de maquiagem aesthetic
- **Topo:** Bolhas, laços e cores pastel. A bancada mais bonita do grupo vai ser a sua.

### Chaveiros e acessórios
- **Título SEO:** `Chaveiros Y2K e acessórios impressos em 3D | ctrl pê`
- **H1:** chaveiros y2k
- **Topo:** Chaveiro que abre lata, que guarda o gloss, que parece câmera. Útil e fofo ao mesmo tempo.

### Games
- **Título SEO:** `Keycaps fofas e acessórios gamer aesthetic | ctrl pê`
- **H1:** keycaps fofas e acessórios gamer
- **Topo:** Teclado mecânico merece personalidade.

### Presentes
- **Título SEO:** `Presente aesthetic criativo e barato | ctrl pê`
- **H1:** presentes aesthetic
- Blocos por preço: **até R$ [30]** · **até R$ [60]** · **kits**. Blocos por pessoa: **pra amiga skincare**, **pra quem joga**, **pra quem acabou de mudar**.

---

## 6. Página de produto (o texto vem da Central)

| Campo no site | Vem de (Central) |
|---|---|
| Nome (H1) | `nome` |
| Título SEO | `{nome} impresso em 3D \| ctrl pê` |
| Meta description | 1ª frase da `descricao` + "Escolha a cor e receba em todo o Brasil." |
| Preço | `preco` (produto sem preço **não aparece** no site) |
| Cores (bolinhas) | produtos irmãos do mesmo `grupo` (`corNome`, `corHex`, foto de cada cor) |
| Fotos | `fotos` |
| Descrição | `descricao` |
| Medidas / peso | `dimensoes` / `peso` (o peso também entra no cálculo do frete) |
| Disponibilidade | estoque pronto − reservado > 0 → **"pronto pra envio"**; senão → **"feito sob encomenda: [X] dias úteis"** |
| Coleção | `colecao` (link para `/colecao/...`) |

**Textos fixos em toda página de produto:**
- Botão: **colocar no carrinho**
- Abaixo do preço: "no Pix: R$ X · ou em até [X]x no cartão"
- Frete: "calcule o frete: [CEP] **calcular**"
- Aviso honesto: "Impressão 3D tem linhas finas de camada: é o charme, não defeito. Cores podem variar um pouco da foto."
- Para produtos de encaixe (espelho de tomada, suporte de notebook, keycap): **"confira antes de comprar"** com o guia de medida.
- Relacionados: "combina com" (mesma coleção).

---

## 7. FAQ (vira `FAQPage` no Google)

1. **Quanto tempo demora?** Pronta entrega sai em [X] dias úteis. Sob encomenda: produção em [X] dias úteis. Depois soma o frete. O prazo total aparece antes de pagar.
2. **Vocês entregam no Brasil todo?** Sim, com rastreio. O frete é calculado pelo CEP no carrinho.
3. **Como eu pago?** Pix ou cartão em até [X]x, pelo Mercado Pago, dentro do site.
4. **Do que é feito?** [PLA], um plástico de origem vegetal (amido de milho ou cana). É leve e firme, mas não gosta de calor forte: nada de carro no sol nem lava-louças.
5. **A peça vem lisa?** Impressão 3D tem linhas de camada bem finas. Faz parte do processo.
6. **O espelho de tomada serve na minha casa?** Confira o padrão (4×2 brasileiro ou americano) no guia da página do produto.
7. **Qual suporte de notebook eu compro?** Meça a espessura do notebook fechado e escolha o vão mais próximo, para cima.
8. **E se chegar quebrado?** Mande foto em até [7] dias e a gente reimprime ou devolve o dinheiro.
9. **Posso trocar ou devolver?** Sim, em até 7 dias depois de receber (direito de arrependimento do Código de Defesa do Consumidor).
10. **Tem desconto pra estudante?** [Sim: cupom X / não por enquanto.]
11. **Como acompanho meu pedido?** Pelo link no e-mail de confirmação.

---

## 8. Textos curtos da compra

| Onde | Texto |
|---|---|
| Carrinho vazio | "seu carrinho tá mais vazio que a geladeira da república." → **ver a loja** |
| Adicionou | "foi pro carrinho! 🦆" |
| Cor esgotada | "essa cor é sob encomenda: +[X] dias" |
| Botão do carrinho | finalizar compra |
| Checkout | "falta pouco. só precisamos saber pra onde mandar." |
| Pix gerado | "copia o código e paga no app do banco. a gente confirma sozinho." |
| Pago | "pago! o pedido #[PED-0000] já entrou na fila da impressora." |
| Recusado | "o banco não liberou dessa vez. tenta outro cartão ou paga no Pix." |
| 404 | "essa página não foi impressa." → **voltar pra home** |
| Newsletter | "cupom de [X]% na primeira compra. sem spam, palavra de pato." |

---

## 9. SEO técnico

- URL sem acento, gerada do nome: `/produto/porta-batom-bolhas-g`. Se o nome mudar na Central, a URL antiga redireciona (301).
- Dados estruturados: `Organization`, `Product` + `Offer` (preço, disponibilidade) em cada produto, `BreadcrumbList`, `FAQPage`.
- `sitemap.xml` automático: produto novo na Central entra, produto excluído sai.
- Fotos em WebP com `alt` gerado do nome + cor ("porta-batom de bolhas rosa impresso em 3D").
- Site leve no celular (o público compra pelo celular, vindo do Instagram e do TikTok).
- Open Graph: o pato no rosa como imagem padrão; em produto, a foto do produto.
- Google Search Console + Merchant Center (produtos aparecendo na aba Shopping de graça).

---

## 10. ⚠️ Antes de lançar

- **Licença dos modelos 3D:** muitos modelos do catálogo são de outros criadores (MakerWorld e outros). Vários sites só permitem uso **não comercial**, e vender pode dar remoção da loja ou processo. Para cada modelo, confiram se a licença permite venda ou se precisam de uma assinatura comercial do criador.
- **Personagens e marcas** (My Melody, Fuligem, Clippy, Burn Book, painel de PS5, iPod, Carmed): vender produto com personagem ou marca de outros sem licença é arriscado. Mesmo que fiquem na loja, não usem esses nomes no título nem no anúncio.

## 11. O que preciso de vocês
- [ ] Prazo de produção e de pronta entrega.
- [ ] Parcelamento e cupom de estudante.
- [ ] CNPJ, e-mail e @ das redes (rodapé).
- [ ] Política de troca (prazo para avisar de peça quebrada).
- [ ] Domínio da loja (ex.: `ctrlpe.com.br`).

## Campo semântico de impressão 3D (aplicado no protótipo)
Usar de forma natural, sem repetir demais na mesma frase: **impressão 3D, impresso em 3D, peça 3D, produto 3D, objeto 3D, impressora 3D, sob encomenda, personalizado, PLA, Curitiba**.
- Títulos: "objetos 3D pra cada cantinho", "peças 3D mais amadas", "impressão 3D de verdade, feita em Curitiba", "presente impresso em 3D que ninguém mais vai dar igual".
- Bloco "impressão 3D de verdade": o que é uma peça 3D, do que são feitos (PLA), por que sob encomenda.
- Descrições de produto: começar pelo tipo + "3D" (ex.: "Chaveiro 3D em formato de câmera instantânea").
- Rodapé: "Loja de impressão 3D em Curitiba. Objetos 3D y2k, peças 3D decorativas e presentes impressos em 3D".
- Textos longos sempre quebrados em frases curtas, um parágrafo por ideia.

## Passo a passo do pedido
1. Escolhe a peça 3D e a cor · 2. Paga no site (Pix ou cartão, Mercado Pago) · 3. A gente imprime sua peça em 3D · 4. Embala e posta nos Correios (Curitiba) · 5. Chega na sua casa, com rastreio.

## Perguntas frequentes (frases completas)
Quanto tempo demora a entrega do meu pedido? · Vocês entregam no Brasil todo? · Como eu calculo o frete? · Quais são as formas de pagamento? · A peça 3D vem lisa? · Do que é feito o produto 3D? · A cor da peça 3D é igual à da foto? · Posso pedir uma peça 3D personalizada? · O que eu faço se minha peça 3D chegar quebrada? · Posso trocar ou devolver meu pedido? · Como eu acompanho meu pedido?

## WhatsApp
Botão flutuante em todas as páginas → wa.me/5541992151906 com a mensagem "Oi, ctrl pê! Vim pelo site e quero tirar uma dúvida." O balão abre sozinho uma vez depois de 7 s; fechou, não volta.
