---
target: painel Administrativo (campos de imagem)
total_score: 21
max_score: 40
na_heuristics: 
p0_count: 3
p1_count: 3
target_identity: "file:/home/user/ibdmar-website/wp-content/themes/ibdmar/page-admin-publicacao-form.php"
target_fingerprint: "sha256:f4404d5230dc44a038c911c2ee35378145726f3b240b325cbe4abcca965cb6cf"
target_path: /home/user/ibdmar-website/wp-content/themes/ibdmar/page-admin-publicacao-form.php
timestamp: 2026-09-28T19-55-03Z
slug: mes-ibdmar-page-admin-publicacao-form-php-de01c933
---
# Crítica de design — Painel Administrativo IBDMar (modo Operate)

Método: dual-agent (A: revisão de design isolada; B: detector mecânico + medição em navegador),
sobre os templates renderizados com stubs do WordPress em desktop 1440 e mobile 390.

## Nota de saúde do design: 21/40 (estado encontrado)

| # | Heurística | Nota | Achado |
|---|---|---|---|
| 1 | Visibilidade do status | 2 | Salvar sem estado de envio; upload de vários MB sem retorno nenhum. |
| 2 | Sistema x mundo real | 3 | Vocabulário do instituto é ótimo; "Resumo (excerpt)" vaza jargão do WP e o seletor de arquivo é "Choose File". |
| 3 | Controle e liberdade | 1 | Sem cancelar, sem desfazer, sem aviso de trabalho não salvo. |
| 4 | Consistência | 2 | input url/date/number/email fora do seletor de estilo: 185x21px ao lado de campos de 58px. |
| 5 | Prevenção de erro | 1 | Nenhuma orientação de dimensão/peso antes do upload; Publicado→Rascunho tira página do ar sem aviso. |
| 6 | Reconhecer em vez de lembrar | 3 | Sidebar persistente e dicas boas; o recorte das imagens fica na cabeça do operador. |
| 7 | Flexibilidade | 2 | Sem paginação, ordenação ou ações em massa. |
| 8 | Estético e minimalista | 3 | Calmo; duas cópias da mesma capa na mesma coluna. |
| 9 | Recuperação de erro | 1 | Uma frase cobre todas as falhas; falha de upload devolve mensagem de SUCESSO. |
| 10 | Ajuda | 3 | Dicas explicam consequência pública; nada explica requisito de imagem. |

## Veredito de especificidade
Autoral na camada de dados, intercambiável na camada visual. O CSS do admin nunca usa
--color-accent-teal (cor de identidade do instituto) e usa --color-secondary uma única vez.

## Evidência determinística (detector + navegador)
- 32 achados no estado inicial -> 18 após as correções desta rodada.
- Contraste: 13 ocorrências de #7d8699 sobre branco = 3,66:1 (AA pede 4,5:1). Token sistêmico.
- Alvos de toque: links "Editar"/"Excluir" da listagem com 15px de altura; nav lateral 40px.
- Tabela da listagem: scrollWidth 1292 x clientWidth 340 no celular (3,8x a viewport).
- Grupo de rádio "Status": 0 pixels de diferença entre focado e não focado (sem anel de foco).
- Falsos positivos confirmados: hover 1,8:1 (cruzamento de tokens não usados juntos),
  cramped-padding no .ibdmar-admin__table-wrap e no ...__card-preview-media, overused-font
  (Montserrat é a fonte de marca do Figma).

## Problemas prioritários
- P0-1 Falha de upload é silenciosa e reportada como sucesso (8 handlers em inc/*.php
  engolem o WP_Error de media_handle_upload e redirecionam com ibdmar_status=salvo).
  NÃO corrigido — muda comportamento de servidor, decisão do Ranyer.
- P0-2 A réplica do card do Catálogo mostrava recorte diferente do site (center vs
  center bottom), raio 8 vs 12 e padding zero. CORRIGIDO.
- P0-3 Controle de upload era input nativo de 253x21px em inglês, sem dimensão, tipo,
  peso, arrastar-soltar nem desfazer. SUBSTITUÍDO pelo componente campo-midia.php.
- P1-4 --sp-12 não existe nos tokens: 4 declarações caíam para zero. CORRIGIDO.
- P1-5 input[type=url|date|number|email|password] sem estilo. CORRIGIDO.
- P1-6 Listagem esconde as próprias ações (74% da linha fora da tela no celular).
  NÃO corrigido.
- P2-7 Nada protege trabalho não salvo. NÃO corrigido.
- P2-8 Salvar sem estado de envio. NÃO corrigido.

## Personas
- Celular: ~600px de sidebar antes do H1 em toda página; tabela ilegível.
- Baixa visão / 55+: todas as dicas a 3,66:1; pílula de rascunho a 3,5:1.
- Propenso a erro: "Excluir" (39x15) a 16px de "Editar" (34x15); despublicar não tem guarda.
