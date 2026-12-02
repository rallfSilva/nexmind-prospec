# NexMind Prospec

Sistema interno de prospecção da NexMind. Ele importa os dados abertos do
Programa Nacional de Transparência Pública (PNTP), da Atricon, e mostra quais
prefeituras, câmaras, consórcios e estatais ficaram abaixo do selo Prata.

## Requisitos

- PHP 8.3 com as extensões `pdo_mysql` (ou `pdo_sqlite`), `mbstring`, `iconv`, `intl` e `zip`
- Composer 2
- MySQL 8 em produção (SQLite serve para desenvolvimento e testes)

Não há etapa de Node/Vite: o CSS fica em `public/css/app.css`.

## Instalação

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan prospec:criar-admin voce@nexmind.net.br "Seu Nome"
```

## Importar os dados do PNTP

Baixe os ZIPs em <https://pntp.atricon.org.br/dados-abertos/> e importe:

```bash
php artisan pntp:importar dados_pntp_2022.zip dados_pntp_2023.zip dados_pntp_2024.zip dados_pntp_2025.zip dados_pntp_2026.zip
```

O comando aceita o ZIP ou a planilha `avaliacoes_pntp_<ano>.xlsx`. Pela tela
Importações PNTP, o gestor envia a planilha `.xlsx` de um ciclo novo.
Reimportar um ciclo substitui as notas dele sem duplicar órgãos.

### Formatos reconhecidos

| Ciclos | Como o órgão é reconhecido | Observações |
| --- | --- | --- |
| 2022 | Estado + município + tipo (prefeitura ou câmara) | "Intermediário*" vira Elevado. Nome e e-mail do responsável não são importados. |
| 2023 a 2025 | Código da entidade no PNTP | Traz código IBGE e linhas "Não Avaliado". |
| 2026 | Código da entidade no PNTP | Nota de 0 a 100, sem município, acentos corrompidos (corrigidos na importação). |

## População e pontuação do lead

```bash
php artisan ibge:populacao
```

Busca a estimativa de população mais recente do IBGE (tabela 6579) para os
5.570 municípios e recalcula a pontuação. Sem internet, use
`--arquivo=resposta-ibge.json` com o JSON já baixado da mesma API.

A pontuação (0 a 100) vale só para órgãos sem selo no ciclo mais recente e é
recalculada a cada importação. Cada regra soma o seu peso: perdeu o selo (30),
está em Elevado (25), transparência crítica (20), sem nota no último ciclo (15),
prefeitura e câmara juntas (15), tamanho do município (até 15), nível Básico (12)
e caiu de nível (10). O gestor ajusta os pesos na tela Pontuação.

## Diagnóstico em PDF

```bash
php artisan pntp:respostas dados_pntp_2026.zip
```

Lê as planilhas `respostas_<UF>_<ano>.xlsx` do ZIP (cerca de 2,8 milhões de respostas
em 2026). Para cada órgão, guarda quantos itens ele atendeu em cada dimensão e quais
itens não atendeu. Na ficha do órgão, o botão **Ver diagnóstico em PDF** gera um
documento para entregar ao cliente com:

- o nível, o índice, os essenciais e quanto falta para o selo;
- a posição entre os órgãos do mesmo tipo no estado e a média nacional;
- a evolução nos ciclos e o atendimento por dimensão;
- a lista do que falta publicar, critério por critério.

## Implantação

Veja [docs/IMPLANTACAO.md](docs/IMPLANTACAO.md) e os scripts da pasta `deploy/`.

## CRM

- **Ficha do órgão**: "Adicionar à minha carteira" abre a oportunidade no funil. Ali ficam a etapa, o valor estimado, os contatos (com link de WhatsApp), o histórico comercial e os lembretes.
- **Funil**: colunas por etapa (Novo lead, Primeiro contato, Diagnóstico apresentado, Proposta enviada, Negociação, Ganho, Perdido). A perda exige motivo.
- **Agenda**: lembretes atrasados, de hoje e dos próximos dias. O menu mostra quantos vencem hoje.
- **Carteiras** (gestor): oportunidades por etapa, valor em aberto, vendas ganhas e lembretes atrasados de cada vendedor.

O vendedor trabalha nos órgãos dele e nos que estão livres; nos dos colegas, só consulta.
O gestor e o administrador abrem, repassam e editam qualquer oportunidade.

## Testes

```bash
php artisan test
```

## Perfis

- **Administrador**: tudo, inclusive usuários.
- **Gestor comercial**: importa dados e vê todo o território.
- **Vendedor**: trabalha nos órgãos da carteira dele e pega órgãos livres.
