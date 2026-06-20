# Guia de Contribuição

Obrigado pelo interesse em contribuir com o site do IBDMar! Este documento
explica o fluxo de trabalho do projeto.

## Fluxo de trabalho com Git

Usamos o fluxo baseado em *branches*. A `main` é sempre a versão estável.

1. **Crie uma branch** para a sua tarefa, a partir da `main`:
   ```bash
   git checkout -b feat/nome-da-funcionalidade
   ```

2. **Faça suas alterações** e confirme em commits pequenos e claros.

3. **Envie a branch** para o GitHub:
   ```bash
   git push origin feat/nome-da-funcionalidade
   ```

4. **Abra um Pull Request** para a `main` descrevendo o que mudou.

## Padrão de mensagens de commit

Usamos o padrão **Conventional Commits**. A mensagem começa com um tipo:

| Tipo       | Quando usar                                       |
|------------|---------------------------------------------------|
| `feat`     | nova funcionalidade                               |
| `fix`      | correção de bug                                   |
| `docs`     | mudança apenas em documentação                    |
| `style`    | formatação, CSS, espaçamento (sem mudar lógica)   |
| `refactor` | reorganização de código sem mudar comportamento   |
| `chore`    | tarefas de manutenção (configs, dependências)     |

**Exemplos:**
```
feat: adiciona filtro de notícias por categoria
fix: corrige menu mobile que não fechava no iOS
docs: atualiza instruções de instalação no README
```

## Nomes de branches

```
feat/painel-eventos
fix/menu-mobile
docs/guia-instalacao
```

## Estilo de código

- Indentação de 4 espaços.
- Comentários em português, explicando o "porquê", não só o "o quê".
- Nomes de variáveis e funções descritivos.
- Antes de commitar JavaScript, rode `npm run check:js` para validar a sintaxe.

## Dúvidas?

Abra uma *issue* no repositório descrevendo o ponto.
