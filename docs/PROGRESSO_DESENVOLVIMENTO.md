# Progresso do desenvolvimento

## Fase 1: base e importação (01/12/2026)

- Projeto Laravel 13 separado do portal, sem etapa de Node: CSS próprio com a identidade NexMind, tema claro e escuro, tela de celular.
- Login com bloqueio após 5 tentativas erradas, perfis Administrador, Gestor comercial e Vendedor, troca de senha, gestão de usuários.
- Importação dos ciclos 2022 a 2026 do PNTP nos três formatos publicados pela Atricon, por comando (ZIP ou planilha) e pela tela (planilha).
- Órgãos ligados entre ciclos pelo código da entidade e, em 2022, pelo estado, município e tipo. Correção automática dos acentos do arquivo de 2026.
- Painel com o mercado por ciclo: abaixo da Prata, perderam selo, em Elevado, por nível, por tipo e por estado.
- Conferência com os arquivos reais: 12.040 órgãos; 7.997 abaixo da Prata em 2026, igual ao relatório de prospecção e aos totais por nível do site do PNTP.
- 23 testes automatizados (127 verificações) passando em SQLite e MySQL 8.

## Fase 2: inteligência (01/12/2026)

- Pontuação do lead de 0 a 100 com oito regras e pesos ajustáveis pelo gestor (tela Pontuação), recalculada a cada importação.
- População estimada do IBGE para os 5.570 municípios (`php artisan ibge:populacao`), usada na pontuação e na lista.
- Lista de órgãos com filtros por estado, tipo, nível, situação (leads, abaixo da Prata, perderam selo, sem nota), pontuação mínima e busca por nome ou município; ordenação por pontuação, nota, população ou nome.
- Exportação da lista filtrada para Excel, com motivos da pontuação.
- Ficha do órgão: motivos da pontuação, órgão irmão do mesmo município, gráfico da nota por ciclo com a linha dos 75% e histórico completo.
- Mapa do Brasil no painel com o percentual abaixo da Prata por estado, ligado à lista.
- Com os dados reais: 9.010 órgãos pontuados; maiores notas 85 (ex.: Sorocaba e Maringá).
- 31 testes automatizados (189 verificações) passando em SQLite e MySQL 8.

## Fase 3: CRM (01/12/2026)

- Oportunidade por órgão, com responsável, etapa, valor estimado e motivo da perda (obrigatório ao perder).
- Na ficha do órgão: abrir ou repassar a oportunidade, contatos com telefone, WhatsApp e e-mail, histórico comercial (ligação, WhatsApp, e-mail, reunião, visita, anotação) e lembretes.
- Mudanças de etapa e de responsável são gravadas automaticamente no histórico.
- Funil de vendas em colunas, com filtro por carteira, mudança de etapa direto no cartão e opção de ver ganhos e perdidos.
- Agenda com lembretes atrasados, de hoje, dos próximos 7 dias e concluídos; contador no menu.
- Tela Carteiras para o gestor, com números por vendedor e lembretes atrasados.
- Lista de órgãos com filtro de carteira (livres, minha, já no funil) e coluna da etapa; exportação com etapa e responsável.
- Permissões: vendedor edita os próprios órgãos e os livres; gestor e administrador, todos.
- 40 testes automatizados (294 verificações) passando em SQLite e MySQL 8.

## Próximas fases

4. Diagnóstico em PDF e implantação na VPS.
