# Encomendas online (takeaway)

Desligadas por defeito. Enquanto estiverem desligadas, `/encomendar` responde 404 e o site só mostra o telefone.

## Ligar
1. Na carta, abrir cada artigo e marcar «Pode ser encomendado online». Só contam artigos com preço fixo: os vendidos ao quilo ficam de fora.
2. Em `/operacao/encomendas/horarios` (admin), definir horários, capacidade, preparação mínima e tempo para responder. **Os valores propostos (15 min, 4 por intervalo, 30 min, 5 min) são exemplos: o dono tem de os confirmar.**
3. Em `/operacao/encomendas`, num dispositivo do restaurante, carregar em «Ligar alertas» e deixar a página aberta, com som.

## Quando o site aceita
Só com tudo isto: ligadas, sem pausa, horas livres e **um dispositivo com alertas ligados**. Esse dispositivo dá sinal a cada 8 s. Sem sinal durante 150 s (`OrderAvailability::ATTENDED_SECONDS`), o site fecha sozinho.

## Estados
`pending → accepted → preparing → ready → collected`. Finais alternativos: `rejected`, `cancelled`, `expired`.
- Sem resposta a tempo, a encomenda expira (`cantinho:expire-orders`, a cada minuto) e aparece um alerta no início. Não pode ser aceite depois.
- O cliente só cancela antes da aceitação. Depois, liga.
- O pagamento é no balcão. O cliente acompanha numa página privada, que atualiza sozinha; não há SMS nem email.

## Dados pessoais
Nome, telefone e nota. `cantinho:purge-order-data` apaga-os ao fim de 30 dias (`PurgeOrderData::RETENTION_DAYS`); ficam artigos e valores. O texto da política de privacidade precisa de revisão legal.

## Testes
`tests/Feature/OrderingTest.php` e `tests/browser/orders.cjs` (restaurante e cliente ao mesmo tempo).

## Um só caminho no site
Com as encomendas ligadas, a página inicial e o take away abrem `/encomendar`. O que é vendido ao quilo fica sempre por telefone, porque o preço final é o da balança. Com elas desligadas, o site só mostra o telefone.
