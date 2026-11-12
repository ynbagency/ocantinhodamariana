---
name: portuguese-validator
description: Use when validating Portuguese text for proper accentuation, after creating user-facing content, seeder data, validation messages, or UI labels. Catches missing accents in Portuguese words.
---

# Portuguese Validator

## Overview

Validate that all user-facing Portuguese text uses proper accentuation and special characters. Missing accents are unacceptable in production content.

## The Iron Law

```
NO PORTUGUESE TEXT WITHOUT PROPER ACCENTUATION
```

Every user-facing string in Portuguese MUST use correct diacritical marks.

## Checklist

### Step 1: Identify Files to Audit

Scan these file types for Portuguese text:
- `modules/[Module]/Resources/views/**/*.blade.php` - UI labels, button text
- `modules/[Module]/Http/Requests/*.php` - Validation messages
- `modules/[Module]/Database/Seeders/*.php` - Display names, descriptions
- `modules/[Module]/Http/Controllers/*.php` - Flash messages
- `resources/views/**/*.blade.php` - Global views
- `resources/lang/pt/*.php` - Language files

### Step 2: Search for Common Missing Accents

Run these searches on target files. Each match is a potential error:

| Search Pattern | Should Be | Character |
|---------------|-----------|-----------|
| `acao` (in quotes/strings) | `ação` | ç + ã |
| `servico` | `serviço` | ç |
| `informacoes` | `informações` | ç + õ |
| `nao` (in strings) | `não` | ã |
| `voce` | `você` | ê |
| `proximo` | `próximo` | ó |
| `codigo` | `código` | ó |
| `numero` | `número` | ú |
| `unico` | `único` | ú |
| `valido` | `válido` | á |
| `obrigatorio` | `obrigatório` | ó |
| `operacao` | `operação` | ç + ã |
| `descricao` | `descrição` | ç + ã |
| `funcao` | `função` | ç + ã |
| `situacao` | `situação` | ç + ã |
| `configuracao` | `configuração` | ç + ã |
| `visualizacao` | `visualização` | ç + ã |
| `remuneracao` | `remuneração` | ç + ã |
| `aprovacao` | `aprovação` | ç + ã |
| `ferias` (in strings) | `férias` | é |
| `relatorio` | `relatório` | ó |
| `calendario` | `calendário` | á |
| `horario` | `horário` | á |
| `salario` | `salário` | á |
| `funcionario` | `funcionário` | á |
| `assinatura` | OK (no accent) | - |
| `usuario` | `utilizador` (PT-PT) | prefer PT-PT |

### Step 3: Verify Character Types

| Type | Characters | Example Words |
|------|-----------|---------------|
| Cedilla | ç | ação, serviço, preço, licença, função |
| Acute | á é í ó ú | próximo, código, será, último, válido |
| Grave | à | às, àquele |
| Circumflex | â ê ô | você, três, avô, referência |
| Tilde | ã õ | não, ações, informações, botões, padrões |

### Step 4: Exclude Non-Content

Do NOT flag accents missing in:
- Variable names: `$acao`, `$servico` (valid PHP)
- Database column names: `rh_acao_created_at` (valid naming)
- CSS classes: `.btn-acao` (valid CSS)
- Route names: `rh.acao.store` (valid routing)
- Array keys: `'acao' => ...` (context-dependent)
- English text in code comments

Only flag text inside:
- String literals in quotes used for display: `'Ação concluída'`
- Blade template text: `<label>Descrição</label>`
- Flash messages: `->with('success', 'Operação realizada')`
- Validation messages: `'required' => 'O campo é obrigatório'`
- Seeder display names: `'name' => 'Visualização'`

### Step 5: Report Format

```markdown
## Portuguese Accentuation Audit: [Module/File]

### Issues Found: X

| File | Line | Found | Should Be | Context |
|------|------|-------|-----------|---------|
| index.blade.php | 42 | "Acao" | "Ação" | Button label |
| Seeder.php | 15 | "Visualizacao" | "Visualização" | Display name |

### Summary:
- Cedilla missing: X occurrences
- Acute missing: Y occurrences
- Tilde missing: Z occurrences
```

## Quick Grep Commands

```bash
# Search for common unaccented words in string contexts
grep -rn '"[^"]*acao[^"]*"' modules/[Module]/
grep -rn "'[^']*servico[^']*'" modules/[Module]/
grep -rn '"[^"]*informacoes[^"]*"' modules/[Module]/
grep -rn "'[^']*descricao[^']*'" modules/[Module]/
```

## Common Mistakes

| Mistake | Fix |
|---------|-----|
| Flagging variable names | Only flag user-facing strings |
| Missing tilde on plural `-ões` | `informações`, `ações`, `botões`, `padrões` |
| Using Brazilian Portuguese | Use PT-PT: `utilizador` not `usuário` |
| Inconsistent accents in same word | Search all occurrences, fix all at once |