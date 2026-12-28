## v3.4.1
Esta versão corrige um conflito de bibliotecas. Com o módulo ativo, as chamadas HTTP do próprio WHMCS 9 que terminavam em erro paravam com um erro fatal. Atualização recomendada para quem usa o WHMCS 9.

### Correções
#### O módulo não substitui mais a biblioteca PSR-7 do WHMCS ([#212](https://github.com/nfe/whmcs-addon/issues/212))
O pacote do módulo trazia as bibliotecas `guzzlehttp/psr7` 1.9.1, `psr/http-message` 1.1 e `ralouphie/getallheaders`, que o módulo não usava. Elas tinham prioridade sobre as do WHMCS.

O WHMCS 9 usa o `guzzlehttp/psr7` 2.8.0. Com a versão antiga no lugar, toda chamada feita com o Guzzle do WHMCS que terminava em erro (falha de conexão, tempo esgotado ou resposta 4xx/5xx) parava com um erro fatal, em vez de seguir o tratamento de erro do WHMCS:

`Call to undefined method GuzzleHttp\Psr7\Utils::redactUserInfo()`

O problema podia atingir qualquer rotina do WHMCS que use o Guzzle, como a importação de e-mails no cron. As três bibliotecas saíram do pacote, e o WHMCS volta a usar as dele.

### Melhorias
- O módulo deixa de depender dos pacotes `whmcsexpert/whmcsexpert` e `plasticbrain/php-flash-messages`. A leitura e a gravação das configurações, a montagem das telas e os avisos da área administrativa passam a usar código próprio, com o mesmo comportamento.

### Notas sobre Atualização e Migração
- Em relação à 3.4.0, não há mudança no banco de dados, nas configurações, no webhook nem nas regras de emissão.
- **Troque a pasta do módulo de uma só vez.** Enquanto os arquivos estão incompletos, o WHMCS pode parar com erro, e uma fatura gerada ou paga pode ficar sem nota. Por isso, não apague a pasta atual antes do envio:
  1. Envie a pasta `NFEioServiceInvoices` nova para um lugar temporário, fora de `modules/addons`.
  2. Com o envio completo, mova a pasta atual para fora de `modules/addons` e ponha a nova no lugar dela.
  3. Acesse **Opções → Módulos Addon → NFE.io NFSe** e clique em **Salvar Alterações**. Se a sua versão é anterior à 3.3.0, faça isso logo depois da troca: até esse passo, as faturas geradas ou pagas ficam sem nota.

  O passo a passo completo está em [Atualização](https://nfe.io/docs/plugins/whmcs/atualizacao/).
- Se você já usa a 3.4.0 e prefere sobrescrever os arquivos, envie primeiro a pasta `lib/Support` e o arquivo `lib/Models/RepositoryInterface.php`, que são novos. Depois, envie o restante, com a pasta `lib/vendor` por último. As pastas `guzzlehttp`, `plasticbrain`, `psr`, `ralouphie` e `whmcsexpert` que sobrarem em `lib/vendor` ficam sem uso e podem ser apagadas. Se a sua versão é anterior à 3.4.0, use a troca da pasta: ela não mistura arquivos de versões diferentes.
- Atualize em um horário de pouco movimento, fora da execução do cron. No fim, confira as faturas geradas ou pagas durante a troca. Se alguma ficou sem nota, use "Emitir Nota Fiscal" na tela da fatura.
- Para voltar atrás, ponha a pasta anterior de volta no lugar. Se você sobrescreveu os arquivos, reinstale a versão anterior, com a pasta `lib/vendor` primeiro.

## v3.4.0
Esta versão deixa de emitir NFS-e para as faturas de Mass Pay (pagamento em massa) e de Adicionar Fundos, que geravam nota em duplicidade com as faturas de serviço. É uma mudança de comportamento fiscal: leia as notas de atualização antes de atualizar.

### Correções
#### Mass Pay e Adicionar Fundos não geram mais NFS-e
A emissão tratava como serviço os itens de pagamento em massa (`Invoice`) e de adição de fundos (`AddFunds`). A fatura de Mass Pay gerava nota, e cada fatura quitada por ela gerava outra nota com os mesmos serviços. A fatura de Adicionar Fundos gerava nota, e a fatura paga com esse crédito gerava outra.

Agora esses itens ficam fora da nota, como já acontecia com os juros (`LateFee`). A nota sai na fatura do serviço: cada fatura quitada pelo Mass Pay gera a própria nota, e a fatura paga com crédito gera nota com o valor cheio dos itens. A regra vale para a emissão automática, a agendada, a manual e a reemissão.

#### Crédito aplicado é forma de pagamento
O critério de emissão passa a usar o subtotal da fatura (valor dos itens antes do crédito) em vez do total. No WHMCS 8 ou anterior, aplicar crédito reduz o total, e uma fatura paga só com crédito ficava sem nota. No WHMCS 9, o crédito vira uma nota de crédito e o total continua bruto, por isso as faturas pagas com crédito já geravam nota, em duplicidade com a nota da adição de fundos. O valor da nota continua sendo o dos itens elegíveis: o crédito aplicado não é abatido.

### Melhorias
- A emissão manual ("Emitir Nota Fiscal") e a reemissão avisam "Fatura #número sem item elegível para NFS-e" quando a fatura não tem item que gere nota, em vez de informar que a nota entrou na fila.
- O Log de Módulo registra (`nf_queue_skipped_items`) os itens descartados por não gerarem NFS-e.
- A descrição da opção "Deduzir descontos da fatura na NF" passa a dizer que ela deduz só os itens de desconto (valor negativo) e que o crédito aplicado não é deduzido. A regra da opção não mudou.

### Notas sobre Atualização e Migração
- **WHMCS 8 ou anterior:** o saldo de crédito comprado antes da atualização já teve nota na adição de fundos. Quando esse crédito pagar uma fatura de serviço, sai outra nota. Confira os saldos de crédito dos clientes antes de atualizar e avalie com o seu contador as notas geradas sobre crédito antigo.
- **WHMCS 8 ou anterior:** faturas pagas só com crédito passam a gerar nota. Espere um aumento no número de notas emitidas.
- **WHMCS 9:** a dupla tributação já acontecia. A atualização corrige esse comportamento a partir dela.
- **Limitação conhecida no WHMCS 9:** cancelar um item de uma fatura já publicada gera uma nota de crédito que o módulo ainda não lê, e a NFS-e sai com o valor do item cancelado.
- Sem mudança no banco de dados. Para voltar atrás, reinstale a versão anterior; as notas já emitidas não mudam.

## v3.3.2
Esta versão corrige uma falha de segurança no download de NFS-e (PDF/XML) pela área do cliente. Atualização recomendada para todas as instalações.

### Segurança
#### Verificação de dono da nota no download de PDF/XML ([GHSA-3pwc-wpfp-qmmj](https://github.com/nfe/whmcs-addon/security/advisories/GHSA-3pwc-wpfp-qmmj))
As ações `downloadNfPdf` e `downloadNfXml` da área do cliente verificavam apenas se havia um cliente autenticado, sem confirmar que a nota solicitada pertencia a ele (CWE-639). Um cliente que obtivesse o ID de uma nota de outro cliente conseguia baixá-la.

O download passa a:
- validar o formato do `nfid` (ObjectId de 24 caracteres hexadecimais), respondendo `400` se inválido;
- localizar a nota pelo `nfe_id` **e** pelo cliente logado, respondendo `404` se ela não pertencer a ele, sem consultar a API da NFE.io;
- usar a empresa emissora gravada no registro local; o parâmetro `c` da URL passa a ser ignorado e permanece apenas por compatibilidade;
- usar o ID do registro local no nome do arquivo XML.

Como camada adicional, o painel de NFS-e na visualização da fatura só é exibido quando a fatura pertence ao cliente logado.

Agradecimento a [kta1kri](https://github.com/kta1kri) pelo reporte responsável.

## v3.3.1
Esta versão corrige a emissão de NFS-e, que passou a falhar com `415 Unsupported Media Type` a partir de 24/07/2026.

### Correções
#### `Content-Type` da emissão alinhado a `application/json`
A requisição de emissão (`POST api.nfe.io/v1/companies/{id}/serviceinvoices`) enviava o cabeçalho `Content-Type: text/json` — um media type não registrado, herdado do módulo `gofasnfeio` original (2021). A API aceitava esse valor historicamente, mas passou a rejeitá-lo, respondendo `415 Unsupported Media Type` com corpo vazio antes mesmo da autenticação. Nenhuma alteração no módulo desencadeou a falha: a mudança foi no lado da API.

Comportamento observado na API em 27/07/2026, mesmo endpoint e payload:

| `Content-Type` enviado | Resposta |
| --- | --- |
| `text/json` | `415` (corpo vazio, sem `WWW-Authenticate`) |
| `application/json` | `401` — passa da negociação de conteúdo e chega à autenticação |

Requisições sem corpo (`GET`, `PUT` sem payload) não são afetadas, o que restringiu o impacto ao fluxo de emissão.

O cabeçalho passa a ser `application/json` na emissão (`Legacy\Functions::gnfe_nf_issue`) e no cliente cURL genérico da v1 (`NFEio\Nfe::executeCurl`), que já era usado por `PUT .../sendemail` e falharia da mesma forma ao ganhar corpo. O `executeWebhookCurl` (API v2) já usava `application/json` e não foi alterado.

## v3.3.0
Esta versão adiciona à emissão de NFS-e os campos da Reforma Tributária para PIS/COFINS e o tipo de tributação do ISSQN (`taxationType`).

### Novos Recursos
#### PIS/COFINS e tipo de tributação (taxationType) na emissão
Passa a ser possível configurar `pisRate`, `cofinsRate` e `taxationType` de forma global (na empresa emissora padrão) e por código de serviço (tela "Alíquotas & Retenções"). Na emissão, o módulo calcula `pisAmount`/`cofinsAmount` (valores sem retenção) a partir das alíquotas — `round(servicesAmount × alíquota / 100, 2)` — e envia `taxationType`, `pisRate`, `cofinsRate`, `pisAmount` e `cofinsAmount` no payload, omitindo os campos não preenchidos. O `taxationType` é validado contra os valores do enum do contrato RTC.

#### Preservação de atributos fiscais na reemissão
A reemissão de notas passa a preservar todos os atributos fiscais da nota original (NBS, indicador de operação, classificação tributária, PIS/COFINS e tipo de tributação), que antes eram perdidos.

Referência: #203 (depende de #200).

## v3.2.1
Esta versão corrige o agrupamento de itens na emissão de NFS-e, que gravava atributos fiscais incorretos e podia fundir itens em notas fiscalmente inválidas.

### Correções
#### Agrupamento de itens por tupla fiscal na emissão
O agrupamento de itens da fatura usava apenas o `serviceCode` como chave, mas gravava `nbsCode`/`operationIndicator`/`classCode` a partir de uma variável de laço que retinha o valor do último item processado. As notas saíam com atributos fiscais incorretos (dependentes da ordem dos itens), e itens de mesmo `serviceCode` com atributos divergentes eram fundidos numa única nota — sendo que uma NFS-e comporta apenas um conjunto de atributos.

Agora os itens são agrupados pela tupla fiscal completa (`serviceCode` + `nbsCode` + `operationIndicator` + `classCode`), cada nota lê os atributos do próprio grupo, e a tupla compõe o `external_id` (evitando colisão entre grupos de mesmo `serviceCode`). Itens com atributos fiscais divergentes passam a gerar notas separadas.

Referência: #200.

## v3.2.0
Esta versão migra a integração de webhooks para a API v2 da NFE.io, corrige a validação HMAC dos callbacks que estava bloqueando 100% das notificações, e inclui melhorias na ordenação da lista de notas fiscais no admin.

### Melhorias
#### Migração da integração de webhooks para API v2
A integração de webhooks foi migrada do endpoint v1 descontinuado (`api.nfe.io/v1/hooks`, que passou a retornar 404) para a API v2 (`api.nfse.io/v2/webhooks`). A migração é automática: webhooks v1 antigos armazenados localmente são detectados como inválidos pela API v2 e o módulo cria um webhook v2 novo na próxima emissão de NF, sem ação manual necessária.

Mudanças associadas:
- Payload de criação alinhado ao schema v2 (envelope `webHook`, campo `uri`, `contentType: "json"`).
- Filtros específicos do ciclo NFS-e aplicados ao webhook (`service_invoice.issued`, `service_invoice.cancelled` e seus estados `*_successfully`/`*_error`/`*_failed`) — reduz ruído de eventos não relacionados a notas de serviço.
- Timeout das chamadas de webhook aumentado de 5s para 30s, alinhado ao comportamento da API v2.

Referência: #196 (supersedes #190 e #191).

#### Ordenação da lista de notas fiscais por data de criação
A listagem de notas fiscais no admin agora ordena por `created_at` em vez do `id` da tabela local. Cenários onde IDs locais não refletem a ordem cronológica de emissão (reemissão, importação manual) passam a ser exibidos na ordem correta. O DataTables client-side também respeita a nova ordem via atributo `data-order` com o valor ISO bruto.

Referência: #197.

### Correções
#### Validação HMAC de webhooks
A comparação da assinatura HMAC do callback estava aplicando `base64_decode()` numa string hexadecimal, causando rejeição de 100% das notificações com HTTP 403 "Assinatura inválida". Corrigido para comparar a assinatura hex recebida diretamente contra `hash_hmac` em hex, alinhado ao formato documentado pela NFE.io e ao padrão `X-Hub-Signature` usado por outros provedores.

Crédito original do diagnóstico: @ianchamba (#190, incorporada via #196).

#### Parsing do envelope de notificação v2
Webhooks v2 entregam o payload no formato `{"action": "<event>", "payload": {...}}`. O callback foi ajustado para desembrulhar esse envelope antes de validar os campos esperados (`id`, `status`, `flowStatus`, `environment`), evitando rejeição com HTTP 400 "Payload inválido".

Referência: #196.

#### Envio de campos IbsCbs vazios
Os campos `operationIndicator`, `classCode` e `nbsCode` da Reforma Tributária estavam sendo enviados como string vazia quando não preenchidos, gerando erro `RNG6110` no provedor. Agora são enviados como `null` nessas condições.

Referência: #188.

## v3.1.1
Esta versão adiciona melhorias na interface administrativa, aprimora o fluxo de cancelamento de notas fiscais e inclui ferramentas de diagnóstico para a configuração de webhooks.

### Novos Recursos
#### Visualização de Informações do Webhook na Página Sobre
Administradores agora podem visualizar informações detalhadas sobre o webhook configurado diretamente na página "Sobre" do módulo, facilitando o diagnóstico de problemas de integração.

**Informações Exibidas:**
- **URL do Webhook**: Endpoint local para recebimento de callbacks da NFE.io
- **ID do Webhook**: Identificador único do webhook registrado na API
- **Secret (mascarado)**: Primeiros 8 caracteres do secret para verificação de segurança
- **Última Verificação**: Timestamp da última validação manual realizada

**Verificação Manual do Webhook:**

Um novo botão "Verificar Status na API" permite que administradores validem sob demanda se o webhook está corretamente configurado na API NFE.io, incluindo:
- Verificação de existência do webhook na API
- Validação de consistência da URL entre configuração local e API
- Verificação de status ativo do webhook
- Logs detalhados de todas as operações de verificação

Esta funcionalidade auxilia no diagnóstico de problemas relacionados ao recebimento de callbacks, reduzindo o tempo de troubleshooting e melhorando a transparência da configuração do sistema.

### Melhorias
#### Tratamento de cancelamento de notas fiscais
O fluxo de cancelamento de notas fiscais foi aprimorado para lidar melhor com cenários de falha parcial ou inconsistências entre o módulo e a API:

- Identificação de cancelamentos parciais: quando apenas parte da série de NFs é cancelada com sucesso, o módulo exibe uma mensagem de aviso listando as notas que falharam e orientando a verificação da empresa emissora configurada.
- Novo status "Falha no Cancelamento" na listagem de notas, permitindo que administradores identifiquem visualmente notas cuja tentativa de cancelamento não foi concluída com sucesso (referência: #180).
- Ajuste na regra de reemissão para considerar notas com status "Cancelled" e "CancelFailed" como elegíveis, evitando que o fluxo fique travado quando a nota já não existe mais na API, mas permanece registrada localmente.
- Mensagens mais claras quando a API informa que a nota não foi encontrada, sugerindo a verificação de possíveis alterações na empresa emissora configurada para a fatura.

### Correções
- Conversão explícita para string ao salvar o ID e o secret do webhook no armazenamento legado, evitando inconsistências de tipo em ambientes mais recentes. Referência: #182.
- Conversão explícita para string dos campos de configuração de empresa (ID da empresa, CNPJ, código de serviço, código NBS, indicador de operação e classificação tributária) antes da persistência, garantindo maior consistência dos dados e compatibilidade com os novos campos adicionados para a Reforma Tributária.

## v3.1.0
A versão 3.1.0 implementa o suporte à Reforma Tributária Brasileira, com a inclusão de novos campos obrigatórios para a emissão de notas fiscais de serviço.

### Novos Recursos
#### Reforma Tributária Brasileira
A versão implementa os requisitos da Reforma Tributária Brasileira, adicionando novos campos obrigatórios para a emissão de notas fiscais de serviço. Estes campos são necessários para empresas optantes do Lucro Real ou Lucro Presumido e devem ser preenchidos tanto na configuração global quanto no cadastro individual de serviços.

**Novos Campos Adicionados:**

- **NBS (Nomenclatura Brasileira de Serviços)**: Classificação obrigatória que identifica o tipo de serviço prestado. Consulte a [tabela de correlação NBS/LC116](https://nfe.io/docs/documentacao/reforma-tributaria/conceitos-funcionais/tabelas-de-referencia/tabela-correlacao-nbs-lc116/) para encontrar o código apropriado para seu serviço.

- **Classificação Tributária (CBS/IBS)**: Define a alíquota aplicável ao serviço conforme a Contribuição Social (CBS) e Imposto sobre Bens e Serviços (IBS). Consulte a [tabela de referência CST](https://nfe.io/docs/documentacao/reforma-tributaria/conceitos-funcionais/tabelas-de-referencia/tabela-referencia-cst-classificacao-tributaria-ibs-cbs/) para determinar a classificação correta.

- **Indicador de Operação (indOp)**: Especifica o tipo de operação de fornecimento do serviço. Consulte a [tabela de referência do Indicador de Operação](https://nfe.io/docs/documentacao/reforma-tributaria/conceitos-funcionais/tabelas-de-referencia/tabela-referencia-indicador-operacao/) para selecionar a operação adequada.

Para detalhes completos sobre a Reforma Tributária e seus requisitos, consulte a [documentação oficial da NFe.io](https://nfe.io/docs/documentacao/reforma-tributaria/).

**Configuração Global (Empresa):**

Os campos podem ser configurados globalmente na seção de configuração da empresa, estabelecendo valores padrão para todos os serviços daquele emissor.

![Configuração Emissor - NBS e Classificação Tributária](/.github/assets/v310/01_configuracao-emissor-campos-cbs-nbs-it.jpg)

![Modal de Configuração do Emissor](/.github/assets/v310/02_configuracao-emissor-campos-modal.jpg)

**Configuração por Serviço:**

Além da configuração global, cada serviço pode ter seus próprios valores para NBS, Classificação Tributária e Indicador de Operação, permitindo maior flexibilidade e precisão na classificação de diferentes tipos de serviços.

![Configuração de Serviço - NBS e Classificação Tributária](/.github/assets/v310/03_configuracao-servico-campos-cbs-nbs-it.jpg)

**Aplicabilidade:**

Estes campos são obrigatórios apenas para empresas com regime tributário de Lucro Real ou Lucro Presumido. Empresas com outros regimes não serão impedidas de configurar estes campos, mas não será necessário preenchê-los.

Referência: [#169](https://github.com/nfe/whmcs-addon/issues/169)

## v3.0.0
A versão 3.0.0 traz melhorias significativas, incluindo suporte a multiempresas, novas funcionalidades e aprimoramentos na usabilidade.

### Novos Recursos
#### Multiempresas
Agora, é possível configurar múltiplos emissores com suporte a multiempresas. Contas da NFe.io com mais de uma empresa cadastrada podem utilizar este recurso para definir diferentes emissores na configuração do módulo. Isso permite associar um cliente do WHMCS a um emissor específico, que será utilizado como emitente para as notas fiscais, independentemente da empresa padrão configurada para emissão.

![Configuração Multiempresas](https://nfe.github.io/whmcs-addon/assets/img/nfeio-whmcs-docs-configuracao-06.png)

- **Emissor Padrão**: Configurações que utilizarem mais de um emissor cadastrado precisarão definir um como padrão. Este emissor será utilizado para todos os clientes que não possuírem uma associação personalizada.
  
- **Associar Clientes**: A nova tela "Associar Clientes" em Configurações permite a associação de um cliente a um emissor específico, garantindo que todos os produtos ou serviços faturados neste cliente tenham como emitente a empresa associada.

![Associar Clientes](https://nfe.github.io/whmcs-addon/assets/img/nfeio-whmcs-docs-configuracao-13.png)

- **Códigos Personalizados**: Com o recurso multiempresa, os códigos personalizados agora podem ser associados a um emissor específico. Isso possibilita definir diferentes códigos de serviços personalizados para diferentes produtos e emissores. Ao cadastrar um novo código de serviço, será necessário selecionar a qual dos emissores cadastrados ele se destina.

![Códigos Personalizados](https://nfe.github.io/whmcs-addon/assets/img/nfeio-whmcs-docs-configuracao-03.png)

- **Alíquotas**: As alíquotas dos códigos personalizados agora estão associadas a um emissor. Ao cadastrar uma nova alíquota, o emissor vinculado ao código de serviço selecionado será exibido.

![Alíquotas](https://nfe.github.io/whmcs-addon/assets/img/nfeio-whmcs-docs-configuracao-10.png)

#### Detalhes da Nota
Uma nova opção "Detalhes" foi adicionada junto às ações da nota. Agora é possível visualizar mais detalhes da nota, como códigos ou mensagens retornadas da API de emissão.

![Detalhes da Nota](https://nfe.github.io/whmcs-addon/assets/changelogs/b7ec7e81-b11a-43c5-b011-17d6ed468fd1.png)

### Melhorias
#### Visualização de Notas
A tabela de visualização de notas emitidas pelo módulo recebeu uma reorganização das colunas e ações, visando adequar as informações e melhorar o layout das ações disponíveis. Os diferentes botões de ações foram agrupados em um sub-menu para uma melhor exibição.

![Visualização de Notas](https://nfe.github.io/whmcs-addon/assets/changelogs/617177f2-3830-4915-8d3c-e4e6d9755fe5.png)

#### Códigos Personalizados
Foram introduzidas melhorias na gestão dos códigos personalizados dos produtos, incluindo novas janelas de cadastramento e confirmações na exclusão de registros.

#### Alíquotas
Melhorias na gestão de alíquotas foram implementadas. Agora, além de novas janelas para cadastramento e exclusão, a tabela exibirá apenas as alíquotas cadastradas, ao contrário da versão anterior que mostrava todos os códigos de serviços personalizados, mesmo sem uma alíquota cadastrada.

#### Demais Melhorias
- Alguns métodos que dependiam de código legado foram reescritos para melhor manutenção.
- Melhorias no código de tratamento do callback para maior legibilidade e performance.
- Registro do número da RPS retornado na emissão da NF no banco de dados do módulo.
- Os processos de download do PDF e XML foram atualizados, agora retornando os arquivos pelo SDK da NFe.io.

### Notas sobre Atualização e Migração
- Algumas reestruturações removeram a dependência de arquivos de versões legadas. É recomendado a exclusão do diretório `NFEioServiceInvoices` existente no WHMCS antes de realizar o upload novamente do diretório.
- Esta versão implementa novas colunas nas tabelas existentes, além de novas que serão responsáveis pelos dados das empresas emissoras cadastradas e pela associação de clientes.
- **Importante**: Sempre realize um backup antes de qualquer atualização.

## 2.2.0 - 2024-06-13

### Novos Recursos

#### Validações para CPF e CNPJ

Foi incluída uma nova classe de auxílio `Validations` no módulo `NFEioServiceInvoices`. Essa classe contém métodos para validar CPFs e CNPJs com base no algoritmo de validação, conforme regras de verificação, ao invés da definição de validade de documento pelo tamanho de caracteres, garantindo a integridade dos dados tratados.

Agora quando o número de documento não for válido, seja um CPF ou CNPJ, o processo de emissão da nota será encerrado e uma mensagem com o motivo será mostrado ao usuário, além de um registro detalhado no log do módulo quando em modo depuração.

![Screenshot of WHMCS - NFE io NFSe (1)](https://github.com/nfe/whmcs-addon/assets/5316107/87fd4fa6-b318-4f1a-84ba-474a301b64b9)

![Screenshot of WHMCS - System Module Debug Log](https://github.com/nfe/whmcs-addon/assets/5316107/0248dab5-fc84-487f-a398-98f6759b05e9)

#### Validação e manipulação de webhook (hmac)

Foi adicionado um novo método de validação de webhook na classe de validação e uma nova manipulação de webhook no arquivo callback. Agora, é possível verificar a assinatura do [webhook (HMAC)](https://nfe.io/docs/documentacao/webhooks/duvidas-frequentes/#2_Como_saber_se_o_webhook_que_recebi_e_da_NFEio) e certificar-se de que é de uma fonte confiável antes de processá-lo.

Também foi melhorado o retorno de erros e códigos de respostas para as chamadas da API ao callback, com isso é possível permitir que a API realize novas tentativas de envio em casos de impossibilidade do processamento na primeira chamada, evitando que atualizações de informações no módulo não sejam prejudicadas por qualquer impossibilidade momentânea do módulo em escutar os retornos.

#### Opção para atualização da nota

Foi adicionado na interface do administrador uma nova opção que permite a atualização do status da nota de forma manual. Com isso, é possível buscar as informações diretamente na API para refletir estas informações no WHMCS.
Este recurso é útil em casos onde as informações do status da nota não foram sincronizados com o módulo.

![image](https://github.com/nfe/whmcs-addon/assets/5316107/edc51efb-7dc5-421c-8839-c8c90570fbe0)

### Melhorias

#### Tratamento de status do cancelamento da nota via API

Refatorado a manipulação do status da nota quando é realizada cancelamento para atender a estrutura atual de retorno da API de cancelamento. Antes, ao cancelar uma nota via API, o objeto de retorno possuía um atributo "message" onde o processo de atualização de notas cancelava se baseava. Agora, a API de cancelamento está retornando a nf no objeto e código de status 202. Devido a isso as notas canceladas não estavam sendo registradas adequadamente.

![Screenshot from 2024-04-27 21-37-02](https://github.com/nfe/whmcs-addon/assets/5316107/2ba93cb4-7da6-4281-bf76-fcf432ab7760)

#### Melhoria no tratamento de erros e registro de status do fluxo

Foi adicionado o registro do valor de flowStatus dos retornos do webhook, garantindo que em cenários de falha ou problemas, a informação deste atributo esteja registrada corretamente para solução de problemas. Com isso será possível analisar as mensagens de retorno de forma mais eficiente e também utilizar seus valores para processamento nas rotinas de mensagens de retorno implementadas nestas atualizações.

![image](https://github.com/nfe/whmcs-addon/assets/5316107/f9284f84-9215-4f8d-9d30-a7d581ec4f7d)

Também foi padronizado os identificadores e adicionado novos registros de log para permitir uma melhor depuração, tanto do retorno do webhook quanto em rotinas internas do módulo.

**NOTA:** A mensagem _ApiNoResponse_ é uma mensagem interna utilizada para identificar quando uma ação de cancelamento não retornou o devido status pela nota já se encontrar cancelada na API ou tiver sua emissão não concluída e o usuário tenta cancelar da mesma forma.

#### Modais de confirmação

Foi adicionado modais de confirmação para as ações de cancelamento e reemissão de notas fiscais. 
Agora, ao realizar uma destas ações, o usuário será questionado se deseja prosseguir com a ação.

### Correções

#### Corrigido problema no registro de timestamp das informações no banco de dados

Foi corrigido um problema na definicao do tipo de valor padrao para os campo de created_at e updated_at nas tabelas do módulo. As informações nao estavam sendo registradas devidamente por algumas definicoes manuais de data de rotinas legadas e também devido a falta de uma definicao de valores padroes para estas colunas do tipo timestamp que poderia gerar uma atribuição equivocada de valores nestes campos.

Detalhes da análise e correcao podem ser encontradas na questao 156 https://github.com/nfe/whmcs-addon/issues/156

#### Corrigido problema de re-emissão duplicada na fatura

Foi corrigido uma condição que poderia levar a emissão duplicada de notas quando administrador tenta gerar novas notas
a partir da visualização de uma fatura. #160

## 2.1.8 - 2023-03-15

### Correções

* Adicionado compatibilidade com PHP 8.x e WHMCS 8.6 #146 #149

## 2.1.7 - 2023-02-08

### Correções

* [BUG] Checagem e criação de webhook

## 2.1.6 - 2022-10-24

### Correções

* [BUG] Nota Fiscal com status "processando" quando emissão falha #143
* Melhora a exibição das mensagens de status na interface web para os administradores.

## 2.1.5 - 2022-09-24

### Correções

* Corrige problema de valor para _initial_date_ retornando nulo, o que impedia a seleção das notas que estão em fila para emissão ocorrer como esperado #139.

## 2.1.4 - 2022-09-01

### Melhorias

* Dropdown de seleção de empresas #72 by @andrekutianski in #131

### Correções

* Em algumas situações, quando a nota local não era sincronizada com a API para emissão e fosse realizada a tentativa de cancelar no WHMCS para uma nova reemissão, um erro era retornado pelo motivo da API não a encontrar para cancelamento (retorno nulo). Agora, quando a resposta de cancelamento da API for nula, a nota local será marcada como cancelada. #133
* Corrige rotina de emissão manual quando initial_date está ausente #132
* Aumenta quantidade máxima de caracteres para código de serviço personalizado #134

### Estilo

* Melhorado nomes e descrição de campos de configuração para refletirem nomes de campos da NFE.io

## 2.1.3 - 2022-06-07

### Correção

* Atualizada a lógica de reemissão das notas ficais, agora quando um administrador realizar a ação a nova nota receberá os dados mais recentes tanto da fatura quanto do cliente. Isso possibilita com que qualquer atualização nestas informações reflita na nota reemitida. (#125)
* Atualizada a lógica de cancelamento das notas ficais. Agora, caso uma fatura possua mais de uma NF, todas serão canceladas. Anteriormente o cancelamento era realizado apenas na nota específica. Com isso é possível cancelar e reemitir notas com informações recentes da fatura do cliente. (#125)
* Adicionado botões com as ações para cancelamento da nota fiscal e reemissão da série na visualizaçã/edição de uma fatura pelo administrador.

### Atualização

* Atualizado pacotes e dependências do composer.

## 2.1.2 - 2022-06-04

### Correção

* Corrige inconsistência nos comandos de cancelamento de nota fiscal do módulo que não permitiam a alteração do status caso houvesse erro na emissão. (#125)
* Corrigido opção para possibilitar que uma nota cancelada possa ser reemitida. Este recurso emite uma nova nota com as mesmas informações da anterior (caso a fatura ou item tenha sido atualizado, essas informações NÃO refletirão na NF reemitida). (#125)

### Melhoria

* Melhoria na diagramação das informações e inserção da coluna para exibição do ID da nota na NFE.io para facilitar identificação.

## 2.1.1 - 2022-05-31

### Correção

* Corrigido erro de `SQLSTATE` ao acessar página de configuração de códigos de serviços #122

## 2.1.0 - 2022-04-11

### Novo Recurso

#### Calculo de descontos existentes na fatura 

Agora é possível deduzir os descontos de uma fatura na nota fiscal. Quando uma fatura possuir um item de desconto ou item com valor negativo, o mesmo será deduzido do valor total da nota a ser emitida. Se uma fatura possuir vários itens de desconto para diferentes serviços, os descontos serão somados e descontados com base no grupo de código de serviço. Este recurso pode ser desativado na configuração do módulo (ativado por padrão) (#118).

#### Emissão de notas com itens consolidados

A partir desta versão, faturas que possuírem diferentes itens com mesmo código de serviço terão seus valores, descontos e descrições consolidadas para emissão em uma única nota fiscal. Se uma fatura possuir itens com diferentes códigos de serviços, os itens com mesmo código serão consolidados em diferentes notas fiscais (#119).

### Melhorado

* Logs: melhorado registro de logs para debug do callback (#55)(#116).
* Alíquotas e Retenções: Agora o valor de retenção para ISS pode ser personalizado por código de serviço e não mais por produto. Com isso evita a possibilidade de produtos com mesmo código de serviço possuam diferentes alíquotas de retenção de ISS (#74).
* Emitir NF para itens faturáveis: A partir desta versão é possível emitir nota fiscal para qualquer tipo de item faturável (hora ou item). Itens faturáveis receberão as configurações de código de serviço, alíquotas e descontos padrões do módulo (#111).
* Emissão em duplicidade: Melhorado mecanismo que evita a geração de notas fiscais duplicadas para a mesma fatura (#110).

### Corrigido

* Possibilidade de clique nos botões de ações na administração mesmo estando desabilitado (#117)

### Removido

* WHMCS 7: Removida compatibilidade com WHMCS 7.

#### Documentação

Documentação do módulo atualizada https://nfe.github.io/whmcs-addon/

## 2.1.0-beta.3 - 2022-04-06

### Corrigido

* **Alíquotas & Retenções**: Edição do campo retenção de ISS na configuração global, não estava persistindo as alterações (da62d68e81742190b124b63e62b4981a198d23c7).
* **Emissão de NF**: Itens de fatura com valor negativo gerava emissão no NF (#115).

### Melhorado

* **Administração**: Exibição da tabela com informações das notas na visualização da fatura pelo administrador (3837188e88d27183db8ee209edec8601707211d1).

### Refatorado

* **Cliente**: Exibição e download em PDF e XML das notas fiscais de uma fatura pelo cliente (#69).

**Full Changelog**: https://github.com/nfe/whmcs-addon/compare/v2.1.0-beta.2...v2.1.0-beta.3

## 2.1.0-beta.2 - 2022-03-18

### Novo recurso

* **Alíquotas & Retenções**: Agora é possível informar a alíquota de retenção do ISS para produtos/serviços em um novo menu na administração do módulo #74

### Corrigido

* **Emissão de NF**: Corrigido indicação de quando emitir a NF personalizada por cliente, a função responsável pela verificação de quando emitir poderia retornar nulo em algumas situações, fazendo com que a nota não fosse emitida conforme a condição desejada.
* Corrigido _namespace_ do banco de dados em algumas classes.

### Melhorado

* **Registro de logs**: Adicionado registro de log na rotina da cron do módulo para que o WHMCS mesmo que não haja notas a serem emitidas grave a informação, facilitando a depuração de eventuais problemas.
* **Migração da v1.4**:  Alterada lógica para compatibilidade quando realizado migração da v1.4 para a v2.1 devido à necessidade de inserção de novas colunas nas tabelas migradas. #112

**Full Changelog**: https://github.com/nfe/whmcs-addon/compare/v2.0.0...v2.1.0-beta.2

## 2.1.0-beta - 2022-03-14

### Novo recurso

- Agora ao criar uma nota é gerado um identificador externo único para evitar a criação de NF em duplicidade (#110).

### Corrigido

- Corrigido lógica de emissão para gerar notas distintas para cada item de uma fatura, manual e automático (#108).
- Corrigido problema no WHMCS 8.2 que somente a nota da primeira fatura era gerada quando executado a cron (#108).
- Corrigido layout dos itens do módulo ao acessar uma fatura pelo admin do WHMCS (#109).

## 2.0.2 - 2021-01-27

### Corrigido
- Corrige a exibição do dropdown "Emitir nota fiscal quando" #107
- Corrige o erro quando o administrador tenta salvar uma edição do perfil do cliente, consequência da ausência do dropdown "Emitir nota fiscal quando" #106

## 2.0.1

* Refatoração do processo de emissão de notas automaticamente conforme a questão #103

## 2.0.0

### Rebrand do Módulo

#### Interfaces

* Nova interface de configuração
* Nova interface de edição de código de serviço
* Nova interface de gestão de notas fiscais

#### Migração

* Adicionada rotina que migra os dados da versão anterior a 2.0 na ativação do módulo. Desta forma não é preciso se preocupar na reconfiguração do módulo.
* Adicionada rotina que migra as configurações persoanlizada do cliente para emissão de nota fiscal.
* Adicionada rotina que migra as notas fiscais da tabela da versão anterior para a nova tabela no banco de dados.
* Adicionada rotina de migração dos códigos de serviço personalizados por produto para a nova tabela.

#### Estrutura de diretórios
#### Nomenclatura do módulo

* Nomenclatura do módulo alterado para `NFEioServiceInvoices`

#### Nomenclatura de funções

* Alteração dos nomes das funções para padronização da nova chave que define a nomenclatura dos nomes conforme convenção do WHMCS
* Inclusão das funções básicas padrões conforme convencionado pelo WHMCS:
  * _config(): https://developers.whmcs.com/addon-modules/configuration/
  * _activate() e _deactivate():  https://developers.whmcs.com/addon-modules/installation-uninstallation/
  * _output(): https://developers.whmcs.com/addon-modules/admin-area-output/
  * _upgrade(): https://developers.whmcs.com/addon-modules/upgrades/
* Refatoração das funções para implantação do _Code Style Guide_ e POO

#### Nomenclatura de tabelas

* Organização das tabelas necessárias pelo módulo no banco de dados
* Padronização dos registros de configuração do módulo na tabela `tbladdonmodules` respeitando o padrão de dados do WHMCS: agora todas as configurações do módulo como campos personalizados, configurações de emissão de nota e etc se concentram nesta tabela de forma a organizar a padronizar os registros necessários na versão anterior do módulo que estavam presentes na própria e em `tblconfiguration` (não recomendada para armazenar configurações persoanlizadas de módulos adicionais)
* Padronização dos arquivos responsáveis por realizar a criação das tabelas do módulo e formatação para o padrão de manipulação de dados SQl com a biblioteca `illuminate/database` padrão do WHMCS.

#### Code Style Guide

* Implementado um code style guide no módulo (POO)
* PSR Coding Standards: reestruturação dos arquivos bases do módulo para inicio da padronização pelas especificações PSR:
  * Padrão de codificação básico PSR-1: http://www.php-fig.org/psr/psr-1/
  * Guia de estilo de codificação PSR-2: http://www.php-fig.org/psr/psr-2/
  * Autoloading Standard PSR-4: https://www.php-fig.org/psr/psr-4/
* Inclusão de comentários e descrições nas classes e funções utilizando `DocBlock` syntax
