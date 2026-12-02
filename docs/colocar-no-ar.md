# Como colocar a loja ctrl pê no ar

Leva uns 20 minutos. Você vai precisar do domínio, da conta nova da Hostinger, do Mercado Pago e do Melhor Envio.

## 1. Hostinger
1. Na conta nova, crie o site com o domínio da loja (ex.: `ctrlpe.com.br`) e ligue o **SSL** (cadeado).
2. Em **Avançado → PHP**, escolha **PHP 8.2 ou mais novo**.
3. Em **Git**, ligue o repositório `todayinmelloslife/Vendas-CrtlPe`, ramo **`deploy`**, pasta `public_html`, com implantação automática.
   (O ramo `deploy` é criado sozinho pelo GitHub com só a pasta `site/`.)

## 2. Central (sistema interno)
1. Entre na Central → **Configurações → Loja virtual → Gerar chave da loja**.
2. Copie o **endereço** e a **chave**. A chave só aparece uma vez.

## 3. Mercado Pago
1. Em **Suas integrações → Criar aplicação** (Checkout Bricks / pagamentos on-line).
2. Em **Credenciais de produção**, copie a **Public Key** e o **Access Token**.
3. Em **Webhooks**, coloque a URL `https://SEU-DOMINIO/webhook.php`, marque o evento **Pagamentos** e copie a **assinatura secreta**.
4. Para parcelar **sem juros**, ative "parcelamento sem juros" na conta do Mercado Pago (quem paga os juros é a loja).

## 4. Melhor Envio
1. **Integrações → Permissões de acesso → Gerar token**, marcando pelo menos **shipping-calculate** (calcular frete).
2. Confira no cadastro o endereço de origem: CEP 80740-560 (Curitiba).

## 5. Instalar
1. Abra `https://SEU-DOMINIO/instalar.php`.
2. Preencha o formulário e clique em **instalar**. A página testa a Central, o Mercado Pago e o Melhor Envio antes de salvar.
3. Pronto! Para trocar alguma chave depois, abra `instalar.php` de novo e use a chave da loja como senha.

## 6. Conferir antes de divulgar
- [ ] Os produtos com preço e foto aparecem (os que têm "Esconder da loja" não).
- [ ] Em cada produto da Central, preencha **Categoria**, **Dimensões** e **Peso** (o frete usa os dois últimos).
- [ ] Faça uma compra de verdade com Pix de valor baixo e confira se ela cai em **Pedidos** na Central. Depois devolva o valor pelo Mercado Pago e confira se o pedido vira "Estornado".
- [ ] Troque a foto de um produto na Central e veja mudar na loja (até 1 minuto).
- [ ] Cadastre o site no Google Search Console e envie `https://SEU-DOMINIO/sitemap.xml`.
