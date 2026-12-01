# Redes sociais (Fase D)

Publicação automática dos pratos do dia no Facebook (página) e no Instagram (conta profissional), com alternativa manual sempre disponível.

## Comportamento

| Situação | Estado | O que acontece |
|---|---|---|
| Meta desligado ou canal incompleto | Não configurado | Nada é enviado. O painel «Pratos de hoje» mostra a imagem e o texto para publicar à mão. |
| 1.ª publicação do dia | Em fila → A publicar → Publicado | Enviada automaticamente pela fila (`PublishSocialChannel`). |
| Versões seguintes (esgotado, correcções) | Não enviado | Não publica sozinha, para não encher o feed. O botão «Enviar a versão N para as redes» envia-a uma vez. |
| Erro temporário (limite de pedidos, serviço Meta) | Em fila | A fila repete até 5 vezes (1 min, 5 min, 15 min, 1 h). |
| Erro definitivo (token inválido, permissão em falta) | Falhou | Aparece um alerta no início. O botão «Tentar novamente» volta a enviar. |
| Facebook sem resposta depois do envio | Por confirmar | **Não repete sozinho**, porque o Facebook não tem chave de idempotência e repetir pode duplicar o post. Veja a página e escolha «Já está publicado» ou «Não saiu, enviar outra vez». |

O Instagram nunca fica «Por confirmar». O contentor de media fica guardado e só pode ser publicado uma vez, por isso repetir é seguro.

Só o menu de hoje pode ser enviado. Um menu de ontem já não é notícia.

## Conteúdo

- **Imagem:** gerada uma vez por publicação, `RenderDailyMenuPost`, 1080×1350 JPEG. Segue `docs/mockups/50-social/pd-post.html`. Fica no disco privado e é servida em `/redes/{publicação}/post.jpg`.
- **Texto:** `BuildSocialCaption` usa só o snapshot publicado e os factos do restaurante (telefone, horário). Não inventa nada (MASTER_SPEC §44). Se um facto faltar, a linha é omitida.

## Configurar (`.env` do servidor, nunca na base de dados)

```
META_ENABLED=true
META_GRAPH_VERSION=v25.0          # actualizar quando o Meta retirar a versão
META_PAGE_ID=…
META_INSTAGRAM_BUSINESS_ID=…      # vazio = só Facebook
META_ACCESS_TOKEN=…               # token de página de longa duração
```

Requisitos do lado do Meta, a validar com as contas reais do restaurante:
- app Meta em modo Live, com revisão aprovada para `pages_manage_posts`, `pages_read_engagement`, `pages_show_list`, `instagram_basic` e `instagram_content_publish`;
- conta Instagram profissional ligada à página do Facebook;
- `APP_URL` em `https://` acessível da Internet, porque o Meta descarrega a imagem do nosso servidor;
- limite do Instagram: 50 publicações por 24 horas.

Para verificar, corra `php artisan cantinho:readiness`. A linha «social channels» diz o que falta.

Antes de abrir ao público, faça o primeiro teste numa página de teste. Os testes automáticos (`tests/Feature/SocialPublishingTest.php`) usam só `Http::fake` e nunca contactam o Meta.
