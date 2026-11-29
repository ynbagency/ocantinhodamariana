# Brief da Fase 2: mockups em direcção A

O dono escolheu a **direcção A «Casa portuguesa»**. A paleta continua alternável (`?p=site|spec`), por isso usa **só tokens CSS** e nunca cores da marca escritas à mão.

## Esqueleto obrigatório de cada página

```html
<!doctype html>
<html lang="pt-PT" data-dir="a"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Secção · Ecrã — estado</title>
<link rel="stylesheet" href="../shared/tokens.css">
<link rel="stylesheet" href="../shared/a.css">
<script src="../shared/frame.js"></script>
<style>/* só o específico desta página */</style></head>
<body>…</body></html>
```

- **Referências visuais aprovadas** (lê-as antes de começar): `01-anchors/*.html`, só os blocos `[data-dir="a"]`. Os componentes já estão em `shared/a.css`:
  - estrutura: `.card`, `.wrap`, `.app`, `.appbar`, `.tabbar`, `.tile`, `.sheet`, `.toast`
  - controlos: `.btn` com `.primary`, `.brand`, `.ghost`, `.danger`, `.sm` e `.block`
  - formulários: `.field`, `.input`, `.check`, `.switch`, `.seg`
  - estado: `.pill` com `.ok`, `.warn`, `.bad`, `.neutral`; `.status`
  - listas: `.dish` (leader pontilhado), `.list` e `.li`
  - mensagens: `.notice` com `.warn`, `.bad`, `.info`; `.empty`, `.skel`
  - site: `header.top` e `footer.site`
  - backoffice em computador: `.desk`, `.side`, `.table`
  - Usa estes componentes; não reinventes.
- **Utilitários de `tokens.css`:**
  - `.ico` com `style="--i:url(../assets/NOME.svg)"` para ícones recoloridos.
  - `.ph` com `data-label="Fotografia · …"` para fotografias, porque não há fotos aprovadas. Nunca uses imagens externas.
  - `.tbd` para conteúdo por aprovar.
  - `.tag-ni` com o texto «Não implementado» em todos os ecrãs sem implementação real hoje.
- **Ícones disponíveis** em `../assets/`: cafetaria, cerveja, decoration, decoration-white, espirituosas, grelhados, icon-pattern(-white), juices, pastelaria, rapidos, sobremesas, take_away, vinho, water (todos `.svg`). O logótipo é `logo-ink.png` ou `logo-white.png` e é **provisório**.
- **Tipografia:**
  - Títulos em `var(--f-display)` (Lemon Smash).
  - Corpo em `var(--f-body)` (Mona Sans, pesos 300, 400 e 600).
  - Script (`--f-script`) não se usa na direcção A, excepto se te for pedido.
- **Uma página HTML por ecrã e estado.** Estados próximos podem ficar na mesma página lado a lado, com `.state-label` por cima de cada um, quando isso tornar a comparação mais clara.
- Sem JavaScript além de `frame.js`, excepto o mínimo indispensável (por exemplo, desenhar um QR ilustrativo). Sem dependências externas.

## Conteúdo: nunca inventar factos

- **Factos reais:**
  - Morada: Av. Visconde de Alverca, n.º 46, 3150-120 Condeixa-a-Nova.
  - Telefone: 964 776 766.
  - Horário: «Todos os dias, das 8h às 22h».
  - Carta e preços: tirados de `../../database/seeders/CantinhoMenuSeeder.php` (lê-o).
- **Exemplos ilustrativos** (podem aparecer, mas são exemplos):
  - Pratos do dia: «Sopa de legumes», «Bacalhau à Brás», «Frango assado com batata».
  - Menu do dia: 9,50 €, «Inclui sopa, bebida e café».
  - Data: «Domingo, 29 de novembro».
  - Cliente: «Ana M.».
  - Operadora: «AM».
  - Bulgária: Banitsa.
- **Por aprovar** (marca sempre com `.tbd`):
  - Recompensa e número de visitas da fidelização (o exemplo é 10 visitas).
  - Textos da Bulgária e história da Mariana.
  - NIF, e-mail de contacto, redes sociais.
  - Textos legais.
  - Tempos e capacidades das encomendas.
- **Português de Portugal** com acentos: «ecrã», «telemóvel», «utilizador», «registo», «actualizar», «fotografia», «Take away». Trata o cliente por «você» na 3.ª pessoa, sem «tu».
- **Tom:** caloroso e directo, frases curtas. O operador tem pouco tempo: os rótulos são verbos («Publicar», «Tentar novamente»).

## Regras de UX do MASTER_SPEC (docs/MASTER_SPEC.md)

- **Alvos e larguras:** alvos táteis de 44 px ou mais; sem scroll horizontal a 390 px.
- **Backoffice:** mobile-first com uma acção primária por ecrã. Depois de publicar, mostra o estado por canal (TV, Site, Instagram, Facebook) e, em caso de falha, «Tentar novamente» (§7, §40). O operador não vê ecrãs técnicos (§20).
- **Fidelização:** QR **rotativo**, nunca estático (§14, §43).
- **TV:**
  - Canvas fixo de 1920×1080, com zonas 34/32/34 em três colunas.
  - Zona segura de 48 px; o texto do painel HOJE tem de ter 40 px ou mais.
  - O fallback é «Pergunte-nos pelos pratos de hoje» (§8, §39).
- **Estados:** inclui sempre os estados vazio, carregamento, erro, offline e sucesso **quando se aplicam** ao ecrã.

## Entrega

1. Escreve só dentro da pasta da tua secção. Não toques em `shared/`, `01-anchors/`, `index.html`, `app/`, `device/`, `ops/` nem `resources/`.
2. Escreve um `manifest.json` na tua pasta com este formato:
   `[{"file":"x.html","title":"Nome curto","group":"Subsecção","w":390,"h":844,"implemented":false,"notes":"o que valida"}]`
   O par `w`/`h` é o viewport de pré-visualização.
3. **Não uses o browser.** Há vários agentes em paralelo e o Playwright é partilhado; a verificação visual é feita depois, de forma central. Antes de terminar, relê cada ficheiro e confirma:
   - os caminhos relativos `../shared/` e `../assets/` estão certos;
   - não há larguras fixas acima de 390 px nos ecrãs móveis;
   - as tags estão fechadas;
   - não há texto em inglês nem «tu».
4. Na resposta final indica: a lista de ficheiros, o que ficou por aprovar e as lacunas do produto que encontraste. Responde em português.
