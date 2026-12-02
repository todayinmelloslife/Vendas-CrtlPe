# Loja ctrl pê (e-commerce) — contexto para o Claude Code

Loja on-line da ctrl pê (objetos y2k impressos em 3D) da Duda. Tudo em português do Brasil; fale com ela de forma simples, sem jargão. Código compacto, sem comentários desnecessários.
Ligada à **Central da Fábrica 3D** (repositório Loja-3d, arquivo `hostinger/loja.php`).

## Arquivos
- `site/` vai para o `public_html` (PHP 8.2 + SQLite, Hostinger). O ramo `deploy` = `git subtree split --prefix site` (feito pelo `.github/workflows/deploy.yml` a cada push no `main`).
  - `lib.php`: config (`../ctrlpe-config.php`, fora da pasta), SQLite (`../ctrlpe-dados/loja.sqlite`, cria sozinho), criptografia AES-256-GCM dos dados do cliente (`sela`/`abre`), catálogo da Central (cache 60 s), frete Melhor Envio (`cotar`, origem CEP 80740-560), Mercado Pago (`mp`, `aplica_pagamento`), envio assinado HMAC para a Central (`central`, `envia_central`, `reenvia_pendentes`).
  - `index.php`: páginas no servidor (início, `/loja`, `/categoria/x`, `/produto/x?cor=id`, `/finalizar`, `/pedido/<ref>`, `sitemap.xml`, `robots.txt`), JSON-LD, CSP com nonce (no `/finalizar` libera os domínios do Mercado Pago).
  - `api.php`: `frete`, `cupom`, `lead`, `pagar` (preço, frete e desconto sempre recalculados no servidor), `status`.
  - `webhook.php`: aviso do Mercado Pago (confere `x-signature` e relê o pagamento na API).
  - `foto.php`: proxy/cache das fotos da Central (`/foto/<id>`).
  - `instalar.php`: instala/ajusta a config testando Central (`loja.php?a=ping`), Mercado Pago e Melhor Envio. Depois de instalado, só ajusta com a chave atual da loja.
  - `assets/loja.css|js`.
- `prototipo/`: protótipo de design (artifact). `docs/`: copy, integração, `colocar-no-ar.md`.
- `testes/e2e_loja.py`: 70 checagens (loja + Central real na 8088 + `mock_servicos.php` na 8091 imitando Mercado Pago e Melhor Envio). `testes/router.php` emula o `.htaccess`.

## Como testar
```
# Central (Loja-3d) instalada em php -S 127.0.0.1:8088 -t hostinger testes/router.php (MariaDB)
php -S 127.0.0.1:8091 testes/mock_servicos.php &
php -S 127.0.0.1:8092 -t site testes/router.php &
python3 testes/e2e_loja.py
```

## Regras decididas
- Visual: branco dominante, verde-limão #b4f50f, rosa-choque #ff2db4, preto; Anton + DM Sans + Fredoka + Silkscreen.
- Produto aparece se na Central for produto/kit, com preço e foto, sem "Esconder da loja". Cores = produtos irmãos (`grupo`). Categoria vem do campo `categoria` da Central.
- Pix com desconto (`pix_desconto`, 5%), cartão até `max_parcelas` (3). Cupom de primeira compra (`cupom_codigo`, 10%) liberado ao deixar o WhatsApp, vale 1 vez por CPF.
- Pedido só vai para a Central depois que o pagamento é confirmado no próprio Mercado Pago; idempotente pelo id do pagamento.
- Sem marcas/personagens de terceiros em títulos e SEO; campo semântico "impressão 3D / peça 3D / objeto 3D".

## Segurança
CSP sem inline (cores das bolinhas via `<style nonce>`), todo dado com `e()`/`esc()`, POST só JSON com Origem conferida, limite por IP, CPF/endereço criptografados, chaves fora da pasta do site, cartão nunca passa pelo servidor (Payment Brick).
