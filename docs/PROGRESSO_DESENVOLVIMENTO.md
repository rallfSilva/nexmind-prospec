# Progresso do desenvolvimento

## Fase 1: base e importação (01/12/2026)

- Projeto Laravel 13 separado do portal, sem etapa de Node: CSS próprio com a identidade NexMind, tema claro e escuro, tela de celular.
- Login com bloqueio após 5 tentativas erradas, perfis Administrador, Gestor comercial e Vendedor, troca de senha, gestão de usuários.
- Importação dos ciclos 2022 a 2026 do PNTP nos três formatos publicados pela Atricon, por comando (ZIP ou planilha) e pela tela (planilha).
- Órgãos ligados entre ciclos pelo código da entidade e, em 2022, pelo estado, município e tipo. Correção automática dos acentos do arquivo de 2026.
- Painel com o mercado por ciclo: abaixo da Prata, perderam selo, em Elevado, por nível, por tipo e por estado.
- Conferência com os arquivos reais: 12.040 órgãos; 7.997 abaixo da Prata em 2026, igual ao relatório de prospecção e aos totais por nível do site do PNTP.
- 23 testes automatizados (127 verificações) passando em SQLite e MySQL 8.

## Próximas fases

2. Inteligência: lista com filtros, ficha do órgão, pontuação do lead, mapa, exportação para Excel.
3. CRM: funil, contatos, atividades, lembretes e carteira por vendedor.
4. Diagnóstico em PDF e implantação na VPS.
