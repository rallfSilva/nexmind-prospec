# NexMind Prospec

- Sistema interno da NexMind (não é vendido aos órgãos), separado do portal NexMind Transparência. Sem multi-tenant.
- Fonte de dados: dados abertos do PNTP (Atricon). Nunca digitar ou inventar notas; tudo vem de `php artisan pntp:importar`.
- Não importar dados pessoais das planilhas (nome e e-mail de responsáveis em 2022).
- Rode `php artisan test` em SQLite e também em MySQL antes de entregar uma fase.
- Textos do sistema em português do Brasil. Rodapé: "Desenvolvido por" + logo NexMind com link para https://nexmind.net.br/.
- Ao fim de cada fase, atualize `docs/PROGRESSO_DESENVOLVIMENTO.md`.
