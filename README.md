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

## Testes

```bash
php artisan test
```

## Perfis

- **Administrador**: tudo, inclusive usuários.
- **Gestor comercial**: importa dados e vê todo o território.
- **Vendedor**: trabalha nos órgãos da carteira dele.
