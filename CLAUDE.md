# IBDMar — tema (RanyerSP/ibdmar-website)

- O Ranyer (contratado externo, dono deste repo) também trabalha nele através
  do Claude Code — commits e PRs vindos de sessões dele podem aparecer com a
  mesma atribuição de IA que as do Marcelo. Isso importa pra quem for
  reescrever histórico ou coordenar merges: não assumir que "commit sem
  atribuição = commit manual do Ranyer".
- Push em `main` dispara o workflow **Deploy homolog** (GitHub Actions) — leva
  uns 12s e vai direto pro homolog.ibdmar.org. Não empurrar pra `main` sem
  revisar antes.
- Não incluir linhas de atribuição de IA (`Co-Authored-By: Claude...`,
  `Claude-Session: ...`) em commits/PRs deste repo — pedido explícito do
  Marcelo (2026-09-28): não quer que pareça que só usa IA.
