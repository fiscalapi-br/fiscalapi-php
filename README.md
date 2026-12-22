# FiscalAPI SDK PHP

SDK oficial em PHP da [FiscalAPI](https://fiscalapi.com.br) para consultar inscrição estadual (SINTEGRA) nos 27 estados, CNPJ na Receita Federal, Simples Nacional, certidões (CND estadual, CND Federal, CNDT, CRF/FGTS), XML de NF-e e de CT-e pela chave e imóvel rural no CNIR/CAFIR e no SIGEF. O Monitor de NF-e acompanha a nota pela chave, sem certificado, e avisa no seu webhook quando ela é cancelada.

Cobre também NFS-e por chave, DIFAL de saída por UF, emissão de NFS-e Nacional, perfil do produtor rural e triagem IBS/CBS do produtor rural. Pacote `fiscalapi-br/fiscalapi-php` no Packagist. Documentação: [docs.fiscalapi.com.br](https://docs.fiscalapi.com.br) e [guia PHP](https://docs.fiscalapi.com.br/docs/guias/php).

- PHP 8.1 ou superior, só com a extensão `curl` (nenhum pacote do Composer).
- Autoload PSR-4 (`FiscalApiBr\`).
- Novas tentativas automáticas em `429` e em falhas temporárias.
- Exceções tipadas para chave inválida, falta de saldo e limite de requisições.

## Instalação

```bash
composer require fiscalapi-br/fiscalapi-php
```

## Antes de começar

1. Crie sua conta em [app.fiscalapi.com.br](https://app.fiscalapi.com.br) e copie a chave de API no painel.
2. **Plano ou recarga:** pela API, toda consulta pede plano ou saldo, a partir de R$ 50 por mês. As 10 consultas grátis do mês são só no painel: teste lá antes de assinar. Sem plano nem saldo, a API responde `402` (`InsufficientBalanceException`). Sem chave, `403` (`AuthenticationException`).
3. Planos e consumo de créditos: [docs.fiscalapi.com.br](https://docs.fiscalapi.com.br/docs/referencia/plans-and-limits).

## Uso rápido

```php
<?php
require 'vendor/autoload.php';

use FiscalApiBr\FiscalAPI;

$api = new FiscalAPI('sua-chave'); // ou defina FISCALAPI_API_KEY

// CNPJ na Receita Federal
$empresa = $api->consultarCnpj('68178106000113');
echo $empresa['result']['razao_social'], ' ', $empresa['result']['situacao_cadastral'], PHP_EOL;

// Inscrição estadual de um produtor rural pelo CPF, em MT (CPF fictício)
$resp = $api->consultarIe('MT', cpf: '52998224725');
foreach ($resp['results'] as $ie) {
    echo $ie['inscricao_estadual'], ' ', $ie['situacao_ie'], ' ', $ie['municipio'], PHP_EOL;
}
```

## Métodos

Todos os métodos devolvem `array` com o JSON da API. Use argumentos nomeados para o documento.

| Método | Endpoint | O que retorna |
|---|---|---|
| `consultarIe($uf, cpf: \| cnpj: \| ie:, secundarias: false)` | [`GET /api/consultar`](https://docs.fiscalapi.com.br/docs/consulta-ie/consultar-ie) | [Inscrições estaduais](https://fiscalapi.com.br/consulta-inscricao-estadual/) em uma UF |
| `consultarIeTodos(cpf: \| cnpj: \| ie:, secundarias: false)` | [`GET /api/consultar-ie-todos`](https://docs.fiscalapi.com.br/docs/consulta-ie/consultar-ie-todos) | Inscrições em todos os estados |
| `consultarCnpj($cnpj, forceFresh: false)` | [`GET /api/consultar-cnpj`](https://docs.fiscalapi.com.br/docs/enriquecimento/consultar-cnpj) | [Dados cadastrais do CNPJ](https://fiscalapi.com.br/consulta-cnpj/) na Receita Federal, com o [regime tributário](https://fiscalapi.com.br/consulta-regime-tributario-cnpj/) |
| `consultarCnd($uf, cpf: \| cnpj:)` | [`GET /api/consultar-cnd`](https://docs.fiscalapi.com.br/docs/cnd/consultar-cnd) | [CND estadual](https://fiscalapi.com.br/cnd-estadual/) (ICMS) com PDF |
| `consultarCndTodos(cpf: \| cnpj:)` | [`GET /api/consultar-cnd-todos`](https://docs.fiscalapi.com.br/docs/cnd/consultar-cnd-todos) | CND estadual em todos os estados disponíveis |
| `consultarCndFederal(cnpj: \| cpf: + dataNascimento:, emitirNova: false)` | [`GET /api/consultar-cnd-federal`](https://docs.fiscalapi.com.br/docs/certidoes-federais/consultar-cnd-federal) | [CND Federal](https://fiscalapi.com.br/cnd-federal/) (Receita Federal + PGFN) |
| `consultarCndt(cpf: \| cnpj:)` | [`GET /api/consultar-cndt`](https://docs.fiscalapi.com.br/docs/certidoes-federais/consultar-cndt) | [CNDT](https://fiscalapi.com.br/cndt/), certidão de débitos trabalhistas |
| `consultarCrfFgts(cpf: \| cnpj:)` | [`GET /api/consultar-crf-fgts`](https://docs.fiscalapi.com.br/docs/certidoes-federais/consultar-crf-fgts) | [CRF/FGTS](https://fiscalapi.com.br/crf-fgts/), regularidade do FGTS |
| `consultarCertidoesTodas(cpf: \| cnpj:, skipEstaduais: false)` | [`GET /api/certidoes-todas`](https://docs.fiscalapi.com.br/docs/certidoes-federais/certidoes-todas) | [Todas as certidões](https://fiscalapi.com.br/certidoes/) em uma chamada |
| `consultarSimplesNacional($cnpj)` | [`GET /api/consultar-simples-nacional`](https://docs.fiscalapi.com.br/docs/enriquecimento/consultar-simples-nacional) | Situação no [Simples Nacional](https://fiscalapi.com.br/consulta-simples-nacional/) e SIMEI |
| `consultarNfse($chave, danfse: false)` | [`GET /api/consultar-nfse`](https://docs.fiscalapi.com.br/docs/nfse/consultar-nfse) | [NFS-e por chave](https://fiscalapi.com.br/consulta-nfse/) (padrão nacional), sem certificado |
| `consultarNfeXml($chave, $certificado, $senha, manifestar: true)` | [`POST /api/consultar-nfe-xml`](https://docs.fiscalapi.com.br/docs/nfe/consultar-nfe-chave) | [XML completo da NF-e](https://fiscalapi.com.br/nfe-por-chave/), com certificado A1 |
| `consultarCteXml($chave, $certificado, $senha)` | [`POST /api/consultar-cte-xml`](https://docs.fiscalapi.com.br/docs/cte/consultar-cte-xml) | [XML completo do CT-e](https://fiscalapi.com.br/cte-por-chave/), com certificado A1 |
| `cadastrarChavesMonitorNfe($chaves, $prazoDias = null)` | [`POST /api/monitor-nfe/chaves`](https://docs.fiscalapi.com.br/docs/monitor-nfe/cadastrar-chaves) | Coloca até 1.000 chaves no [Monitor de NF-e](https://fiscalapi.com.br/monitor-nfe/) |
| `removerChavesMonitorNfe($chaves)` / `removerChaveMonitorNfe($chave)` | [`POST /api/monitor-nfe/chaves/remover`](https://docs.fiscalapi.com.br/docs/monitor-nfe/remover-chaves) / `DELETE /api/monitor-nfe/chaves/{chave}` | Para de monitorar |
| `listarChavesMonitorNfe($status, $ativo, $alteradoDesde, $cursor, $limite)` / `iterarChavesMonitorNfe(...)` | [`GET /api/monitor-nfe/chaves`](https://docs.fiscalapi.com.br/docs/monitor-nfe/consultar-chaves) | Chaves monitoradas (uma página / todas) |
| `consultarChaveMonitorNfe($chave)` | [`GET /api/monitor-nfe/chaves/{chave}`](https://docs.fiscalapi.com.br/docs/monitor-nfe/consultar-chaves) | Situação, eventos e entregas que falharam |
| `cadastrarWebhookMonitorNfe($url)`, `consultarWebhookMonitorNfe()`, `removerWebhookMonitorNfe()`, `rotacionarSegredoWebhookMonitorNfe()`, `testarWebhookMonitorNfe()` | [`/api/monitor-nfe/webhook`](https://docs.fiscalapi.com.br/docs/monitor-nfe/webhook) | Webhook dos avisos |
| `criarEmpresaNfse($empresa)`, `listarEmpresasNfse()`, `obterEmpresaNfse($empresaId)`, `atualizarEmpresaNfse($empresaId, $mudancas)` | [`/api/nfse/empresas`](https://docs.fiscalapi.com.br/docs/emissao-nfse/empresas) | Empresas emissoras de NFS-e |
| `enviarCertificadoNfse($certificado, $senha)` / `excluirCertificadoNfse($raiz)` | [`PUT /api/nfse/certificados`](https://docs.fiscalapi.com.br/docs/emissao-nfse/certificados) / `DELETE /api/nfse/certificados/{raiz}` | Certificado A1 da empresa (multipart) |
| `emitirNfse($nota, $idempotencyKey = null)` | [`POST /api/nfse/notas`](https://docs.fiscalapi.com.br/docs/emissao-nfse/emitir-nota) | [Emite NFS-e](https://fiscalapi.com.br/emissao-nfse/) (assíncrono, `202`) |
| `obterNfse($notaId)`, `listarNfse(status:, ambiente:, referencia:, atualizadaDesde:, cursor:, limite:)` / `iterarNfse(...)` | [`GET /api/nfse/notas`](https://docs.fiscalapi.com.br/docs/emissao-nfse/consultar-notas) | NFS-e emitidas (uma / uma página / todas) |
| `cancelarNfse($notaId, $motivo, $justificativa)`, `substituirNfse($notaId, $substituicao)` | [`POST /api/nfse/notas/{id}/cancelamento`](https://docs.fiscalapi.com.br/docs/emissao-nfse/cancelar-substituir) e `/substituicao` | Cancela ou substitui |
| `baixarXmlNfse($notaId)` / `baixarPdfNfse($notaId)` | [`GET /api/nfse/notas/{id}/xml`](https://docs.fiscalapi.com.br/docs/emissao-nfse/consultar-notas) e `/pdf` | XML autorizado e DANFSe (bytes) |
| `configurarWebhookNfse($url)`, `obterWebhookNfse()`, `removerWebhookNfse()`, `reenviarWebhookNfse($notaId)` | [`/api/nfse/webhook`](https://docs.fiscalapi.com.br/docs/emissao-nfse/webhook) | Webhook da emissão |
| `consultarDifalSaida($competencia, $certificado, $senha, $ufs = [])` | [`POST /api/consultar-difal-saida`](https://docs.fiscalapi.com.br/docs/difal/consultar-difal-saida) | [DIFAL de saída](https://fiscalapi.com.br/consulta-difal/) por UF de destino (Beta) |
| `consultarSigef(cpf: \| cnpj:)` | [`GET /api/consultar-sigef`](https://docs.fiscalapi.com.br/docs/sigef/parcelas) | Parcelas certificadas no SIGEF/INCRA |
| `consultarSigefParcela($uuid, forceFresh: false)` | [`GET /api/consultar-sigef-parcela`](https://docs.fiscalapi.com.br/docs/sigef/parcela-por-uuid) | Uma parcela com polígono, vértices e confrontantes |
| `consultarCnir(cpf: \| cnpj:)` | [`GET /api/consultar-cnir`](https://docs.fiscalapi.com.br/docs/cnir/imoveis-rurais) | [Imóveis rurais no CNIR/CAFIR](https://fiscalapi.com.br/cnir-cafir/) |
| `consultarCarImovel($codigo, forceFresh: false)` | [`GET /api/consultar-car-imovel`](https://docs.fiscalapi.com.br/docs/car/imovel) | [Imóvel no CAR](https://fiscalapi.com.br/consulta-car/) com situação, área e polígono |
| `consultarCarEntorno(codigo: \| lat: + lng: \| bbox:, raioM:, limite:, pagina:, geometriaSaida:)` | [`GET /api/consultar-car-entorno`](https://docs.fiscalapi.com.br/docs/car/entorno) | Imóveis do CAR numa área |
| `consultarCarEntornoPorGeometria($geometria, bufferM:, limite:, pagina:, geometriaSaida:)` | [`POST /api/consultar-car-entorno`](https://docs.fiscalapi.com.br/docs/car/entorno) | Imóveis do CAR que cruzam um polígono |
| `consultarCarDemonstrativo($codigo, forceFresh: false)` | [`GET /api/consultar-car-demonstrativo`](https://docs.fiscalapi.com.br/docs/car/demonstrativo) | Demonstrativo do imóvel no CAR |
| `consultarCarMatriculas($codigo, forceFresh: false)` | [`GET /api/consultar-car-matriculas`](https://docs.fiscalapi.com.br/docs/car/matriculas) | Matrículas ligadas ao imóvel do CAR |
| `lerReciboCar($pdf)` | [`POST /api/ler-recibo-car`](https://docs.fiscalapi.com.br/docs/car/recibo) | Lê o recibo de inscrição do CAR (PDF, até 5 MB) |
| `consultarOnrImovel($tipo, valor:, cns:, matricula:)` | [`GET /api/consultar-onr-imovel`](https://docs.fiscalapi.com.br/docs/onr/imovel) | [Imóvel no registro de imóveis (ONR)](https://fiscalapi.com.br/consulta-onr/) |
| `consultarOnrEntorno(lat: + lng: \| bbox:, raioM:, camadas:, geometriaPrecisa:)` | [`GET /api/consultar-onr-entorno`](https://docs.fiscalapi.com.br/docs/onr/entorno) | Imóveis do registro numa área |
| `consultarOnrCircunscricao($lat, $lng)` | [`GET /api/consultar-onr-circunscricao`](https://docs.fiscalapi.com.br/docs/onr/circunscricao) | Cartório competente pelo ponto |
| `perfilProdutor(cpf: \| cnpj:)` | `GET /api/perfil-produtor` | Perfil consolidado do produtor |
| `triagemIbsCbsProdutor($cpf, $finalidade, nome:, declaracao:)` | [`POST /api/triagem-ibs-cbs-produtor`](https://docs.fiscalapi.com.br/docs/triagem-ibs-cbs/produtor-rural) | [Triagem IBS/CBS do produtor rural](https://fiscalapi.com.br/triagem-ibs-cbs-produtor-rural/): nível de indício de 1 a 4 |

Ainda sem método neste SDK, só pela API REST: [NFC-e por chave](https://fiscalapi.com.br/consulta-nfce/) ([como chamar](#nfc-e-por-chave-rota-rest)) e [XML de NF-e sem certificado](https://fiscalapi.com.br/xml-nfe-sem-certificado/) ([documentação](https://docs.fiscalapi.com.br/docs/nfe/consultar-nfe-xml-sem-certificado)).

Informe **um** documento por chamada. Pontuação é aceita.

## Exemplos

### Inscrição Estadual em todos os estados

```php
$resp = $api->consultarIeTodos(cnpj: '12.345.678/0001-95');
if (($resp['complete'] ?? true) === false) {
    echo "Algum estado não respondeu; tente de novo antes de concluir que não há IE.\n";
}
foreach ($resp['results'] as $uf) {
    foreach ($uf['results'] as $ie) {
        echo $uf['uf'], ' ', $ie['inscricao_estadual'], ' ', $ie['situacao_ie'], PHP_EOL;
    }
}
```

### CNPJ

```php
$empresa = $api->consultarCnpj('12345678000195');
echo $empresa['result']['razao_social'], ' — ', $empresa['result']['situacao_cadastral'], PHP_EOL;

// Regime tributário: "SIMPLES NACIONAL", "MEI", "LUCRO PRESUMIDO", "LUCRO REAL"...
echo $empresa['result']['enquadramento_tributario']['irpj'] ?? 'sem informação', PHP_EOL;

// Dado atual, sem cache (consome mais créditos):
$api->consultarCnpj('12345678000195', forceFresh: true);
```

### Simples Nacional

```php
$r = $api->consultarSimplesNacional('11222333000181');
var_dump($r['optante_simples'], $r['situacao_simei'], $r['regime_regular_ibs']);
```

### NFS-e por chave

```php
$nfse = $api->consultarNfse(
    '35503082211222333000181000000000012326100000045676',
    danfse: true, // opcional: PDF do DANFSe em base64
);
echo $nfse['emitente']['razao_social'], ' — ', $nfse['tributacao_municipal']['valor_servico'], PHP_EOL;
```

Uma consulta nova leva de 30 a 60 segundos. Só a NFS-e entregue é cobrada.

### Certidões com PDF

```php
$cnd = $api->consultarCnd('MT', cpf: '12345678909');
echo $cnd['result']['status'], ' até ', $cnd['result']['validade_iso'], PHP_EOL;
if (!empty($cnd['result']['pdf_base64'])) {
    file_put_contents('cnd-mt.pdf', base64_decode($cnd['result']['pdf_base64']));
}

$federal = $api->consultarCndFederal(cnpj: '12345678000195');
// CPF: a Receita exige a data de nascimento (DD/MM/AAAA ou AAAA-MM-DD)
$federalPf = $api->consultarCndFederal(cpf: '12345678909', dataNascimento: '12/04/1985');
$trabalhista = $api->consultarCndt(cnpj: '12345678000195');
$fgts = $api->consultarCrfFgts(cnpj: '12345678000195');
```

O campo `status` vem como `negativa`, `positiva`, `positiva_com_efeitos_de_negativa`, `nao_contribuinte`, `sem_certidao` ou `erro`.

### XML de NF-e por chave

```php
$resp = $api->consultarNfeXml(
    '35260112345678000195550010000012341000012345',
    'certificado.pfx',           // caminho do arquivo ou conteúdo em base64
    'senha-do-certificado',
);
$nota = $resp['resultados'][0];
if ($nota['status'] === 'ok') {
    file_put_contents($nota['chave'] . '.xml', $nota['xml']);
} else {
    echo $nota['status'], ': ', $nota['mensagem'], PHP_EOL;
}
```

O certificado A1 precisa ser de um participante da nota (emitente, destinatário, transportador ou autorizado) e **não é armazenado** pela API. Só há cobrança quando o XML é devolvido.

### XML de CT-e por chave

```php
$cte = $api->consultarCteXml(
    '51261011222333000181570010000001231123456784',
    'certificado.pfx',           // caminho do arquivo ou conteúdo em base64
    'senha-do-certificado',
);
if ($cte['status'] === 'ok') {
    file_put_contents($cte['chave'] . '.xml', $cte['xml']);
} else {
    echo $cte['status'], ': ', $cte['mensagem'], PHP_EOL;
}
```

Aceita CT-e (modelo 57), CT-e OS (67) e GTV-e (64). O certificado A1 precisa ser de um participante do documento (emitente, tomador, remetente, destinatário, expedidor ou recebedor) e **não é armazenado** pela API. Só há cobrança quando o XML é devolvido.

### Monitor de NF-e por chave

Cadastre as chaves e a FiscalAPI acompanha cada nota na SEFAZ por até 180 dias. Quando a nota é cancelada, denegada ou recebe um evento (carta de correção, por exemplo), chega um aviso no seu webhook. Sem certificado.

```php
// 1. Webhook (uma vez). Guarde o segredo: ele só volta aqui.
$segredo = $api->cadastrarWebhookMonitorNfe('https://seu-sistema.com/fiscalapi/avisos')['segredo'];

// 2. Chaves: até 1.000 por chamada
$r = $api->cadastrarChavesMonitorNfe(
    ['35261111222333000181550010000001231123456787'],
    prazoDias: 180, // opcional, de 1 a 180
);
echo $r['aceitas'], ' ', $r['valor_cobrado'], PHP_EOL;
foreach ($r['resultados'] as $item) {
    if ($item['situacao'] === 'invalida') {
        echo $item['chave'], ' ', $item['motivo'], PHP_EOL;
    }
}

// 3. Consultar e listar
$nota = $api->consultarChaveMonitorNfe('35261111222333000181550010000001231123456787');
foreach ($api->iterarChavesMonitorNfe(alteradoDesde: '2026-11-21T00:00:00-03:00') as $item) {
    echo $item['chave'], ' ', $item['status'], ' ', $item['entregas_falhas'], PHP_EOL;
}
```

Cobra uma vez por chave aceita. Chave já monitorada não é cobrada de novo; chave inválida volta com `motivo` e não é cobrada. Sem saldo para todas, `InsufficientBalanceException` e nenhuma entra.

**Receber o aviso.** Confira a assinatura com o corpo **bruto** (`php://input`, antes do `json_decode`):

```php
use FiscalApiBr\Webhook;

$corpo = file_get_contents('php://input');
$ok = Webhook::verificarAssinatura(
    $corpo,
    $_SERVER['HTTP_X_FISCALAPI_ASSINATURA'] ?? null,
    $_SERVER['HTTP_X_FISCALAPI_TIMESTAMP'] ?? null,
    (string) getenv('FISCALAPI_WEBHOOK_SEGREDO'),
    tolerancia: 300, // padrão, em segundos
);
if (!$ok) {
    http_response_code(401);
    exit;
}
$aviso = json_decode($corpo, true);
// deduplique por $aviso['id']: a entrega é "pelo menos uma vez"
http_response_code(200); // responda 2xx em até 10 s
```

A assinatura é `v1=` + HMAC-SHA256 do segredo inteiro (`whsec_...`) sobre `"{timestamp}." . corpo`. Depois de `rotacionarSegredoWebhookMonitorNfe()`, o cabeçalho traz `v1=nova,v1=anterior` por 24 h: o helper aceita qualquer uma. Tipos de aviso: `nfe.status_alterado`, `nfe.evento_registrado`, `nfe.monitoramento_encerrado` e `teste`. Detalhes: [documentação do monitor](https://docs.fiscalapi.com.br/docs/monitor-nfe/visao-geral).

### Emissão de NFS-e Nacional

Emita a NFS-e do padrão nacional pela sua empresa, assinada com o certificado A1 dela. A nota é processada em segundos e o resultado chega por webhook. Homologação é grátis (1.000 notas por mês); em produção, só a nota autorizada é cobrada.

**Primeira nota (homologação):**

```php
$api = new \FiscalApiBr\FiscalAPI(getenv('FISCALAPI_API_KEY'));

// 1. Certificado A1 (e-CNPJ ICP-Brasil) da empresa, uma vez: caminho, base64 ou bytes
$api->enviarCertificadoNfse('empresa.pfx', (string) getenv('SENHA_CERTIFICADO'));

// 2. Empresa emissora (fictícia: troque pelos dados da sua)
$empresa = $api->criarEmpresaNfse([
    'cnpj' => '11.222.333/0001-81',
    'razao_social' => 'Exemplo Servicos de Tecnologia Ltda',
    'im' => '123456',
    'cod_mun_ibge' => '4106902', // Curitiba
    'regime' => ['op_simp_nac' => 3, 'reg_ap_trib_sn' => 1], // ME/EPP do Simples
    'serie' => '00001',
]);

// 3. Webhook (opcional). O segredo só volta no primeiro cadastro: guarde-o.
$segredo = $api->configurarWebhookNfse('https://seu-sistema.com.br/webhooks/nfse')['segredo'];

// 4. Emita
$nota = $api->emitirNfse([
    'empresa_id' => $empresa['id'],
    'ambiente' => 'homologacao',
    'referencia' => 'teste-0001', // o seu id do pedido; obrigatório em produção
    'preset' => 'simples_servico',
    'competencia' => '2026-11-22',
    'tomador' => ['tipo' => 'cnpj', 'documento' => '12.345.678/0001-95', 'nome' => 'Cliente Exemplo Comercio Ltda'],
    'servico' => [
        'codigo_tributacao_nacional' => '01.07.01',
        'descricao' => 'Suporte técnico em informática, novembro de 2026',
    ],
    'valores' => ['valor_servico' => '1500.00', 'percentual_tributos_aproximado' => '6.00'],
]);
echo $nota['id'], ' ', $nota['status'], PHP_EOL; // "pendente"; avisos em $nota['avisos']

// 5. Sem webhook, consulte
$atual = $api->obterNfse($nota['id']);
if ($atual['status'] === 'autorizada') {
    file_put_contents('danfse.pdf', $api->baixarPdfNfse($nota['id']));
    file_put_contents('nfse.xml', $api->baixarXmlNfse($nota['id']));
} elseif ($atual['status'] === 'rejeitada') {
    print_r($atual['erros']); // [['codigo' => ..., 'descricao' => ...]]
}
```

Para produção, troque `ambiente` para `'producao'` e mande sempre a `referencia` (ou o segundo argumento `$idempotencyKey`): repetir o mesmo pedido devolve a nota que já existe, sem emitir outra. Com ela, o SDK também repete a chamada em falha de rede e `5xx`. Sem nenhuma das duas, `emitirNfse` em produção lança `InvalidArgumentException` antes de chamar a API. Mande valores como texto (`'1500.00'`).

**Cancelar, substituir e sincronizar:**

```php
$api->cancelarNfse($notaId, 1, 'Valor do serviço informado errado na nota.');

$nova = $api->substituirNfse($notaId, [
    'referencia' => 'pedido-1001-v2',
    'motivo' => '99',
    'justificativa' => 'Descrição corrigida a pedido do cliente.',
    'competencia' => '2026-11-20',
    'tomador' => $tomador,
    'servico' => $servico,
    'valores' => $valores + ['iss' => ['tributacao' => 1]],
]);

foreach ($api->iterarNfse(ambiente: 'producao', atualizadaDesde: $ultimoUpdatedAt) as $n) {
    // trate repetidos pelo id
}
```

**Receber o aviso.** O webhook da emissão usa o mesmo esquema de assinatura do Monitor de NF-e, e o mesmo helper serve:

```php
$corpo = file_get_contents('php://input'); // corpo bruto, antes do json_decode
$ok = \FiscalApiBr\Webhook::verificarAssinatura(
    $corpo,
    $_SERVER['HTTP_X_FISCALAPI_ASSINATURA'] ?? null,
    $_SERVER['HTTP_X_FISCALAPI_TIMESTAMP'] ?? null,
    (string) getenv('FISCALAPI_NFSE_WEBHOOK_SEGREDO'),
);
if (!$ok) {
    http_response_code(401);
    exit;
}
$aviso = json_decode($corpo, true);
// $aviso['evento']: autorizada, rejeitada, cancelada, substituida ou cancelamento_recusado
// deduplique por X-FiscalAPI-Entrega + $aviso['updated_at']; filtre por $aviso['ambiente']
http_response_code(204); // responda 2xx em até 10 s
```

Erros da API chegam com o código em `$e->errorCode` (ex.: `NFSE_DADOS_INVALIDOS`, com a lista em `$e->body['erros']`; `NFSE_REFERENCIA_EM_USO`; `NFSE_TERMOS_PENDENTES`). Campos, presets, IBS/CBS e a tabela de erros: [documentação da emissão](https://docs.fiscalapi.com.br/docs/emissao-nfse/visao-geral).

### DIFAL de saída por UF de destino (Beta)

```php
$difal = $api->consultarDifalSaida(
    '2026-10',
    'certificado-do-emitente.pfx', // caminho do arquivo ou conteúdo em base64
    'senha-do-certificado',
    ['RS', 'SC'],                  // omita para as 10 UFs
);
foreach ($difal['ufs'] as $uf) {
    echo $uf['uf'], ' ', $uf['status'], ' ', $uf['valor_em_aberto'], PHP_EOL;
    foreach ($uf['notas'] as $nota) {
        if ($nota['em_aberto']) {
            echo '  ', $nota['serie'], ' ', $nota['numero'], ' ', $nota['situacao_guia_difal'], PHP_EOL;
        }
    }
}
if (!$difal['completo']) {
    echo 'Alguma UF não veio completa: os totais podem estar incompletos.', PHP_EOL;
}
```

Lista as NF-e do mês com DIFAL e FCP destacados, a situação da guia de cada nota e o valor em aberto, nas UFs de destino AC, AP, DF, GO, MS, MT, RR, RS, SC e SE. O certificado A1 é o do **emitente** das notas e **não é armazenado** pela API. Só `paga` quita: `sem_guia_no_portal`, `pendente_pagamento` e `geracao_rejeitada` somam em `valor_em_aberto`, menos em DF, GO e MT, onde a guia é emitida no sistema da SEFAZ e a nota `sem_guia_no_portal` soma em `valor_a_conferir`. Cobra 1 consulta por UF com `status` `ok`. Guia emitida fora do portal (ERP, Portal GNRE) não aparece. Detalhes: [documentação](https://docs.fiscalapi.com.br/docs/difal/consultar-difal-saida).

### Imóvel rural

```php
$sigef = $api->consultarSigef(cpf: '12345678909');
foreach ($sigef['result']['parcelas'] ?? [] as $p) {
    echo $p['denominacao'], ' — ', $p['area_ha'], ' ha — ', $p['municipio'], '/', $p['uf'], PHP_EOL;
}

$parcela = $api->consultarSigefParcela('0f1e2d3c-4b5a-6978-8a9b-0c1d2e3f4a5b');
echo $parcela['result']['geometria_wkt'], PHP_EOL;

$cnir = $api->consultarCnir(cpf: '12345678909');
echo $cnir['total_imoveis'], " imóveis\n";
```

### NFC-e por chave (rota REST)

Para consultar um cupom fiscal eletrônico (NFC-e, modelo 65) só com a chave de acesso, sem certificado, chame a rota direto, com a mesma chave de API do SDK:

```bash
curl --max-time 100 -X POST "https://api.fiscalapi.com.br/api/consultar-nfce" \
  -H "X-API-Key: $FISCALAPI_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{"chave":"35261199999999000191650010000000011000000017"}'
```

A chave de acesso do exemplo é fictícia: com a [chave de homologação](https://docs.fiscalapi.com.br/docs/getting-started/homologacao) (`fapi_test_`), ela devolve um cupom de teste, sem custo. Trate a resposta pelo campo `status`: em `ok`, `situacao.codigo` vem `autorizada` ou `cancelada` (ou `desconhecida`, se não deu para conferir na hora) e `nota` traz `emitente`, `itens`, `valor_total` e `pagamentos`. Os outros valores são `nao_encontrado`, `erro` e `uf_indisponivel`.

| Rota | O que volta | Estados | Starter | Pro | Enterprise |
|---|---|---|---|---|---|
| [`POST /api/consultar-nfce`](https://docs.fiscalapi.com.br/docs/nfce/consultar-nfce) | Nota completa: emitente, itens, totais, pagamentos e situação | 24 (em AC, ES e RR, só a situação) | R$ 0,20 | R$ 0,13 | R$ 0,07 |
| [`POST /api/consultar-nfce-situacao`](https://docs.fiscalapi.com.br/docs/nfce/consultar-nfce-situacao) | Se o cupom existe, está autorizado ou foi cancelado | 27 | R$ 0,04 | R$ 0,025 | R$ 0,01 |

Preço por nota encontrada, com os créditos do plano. Nota não encontrada e falha não são cobradas. As duas rotas cobrem, em geral, notas dos últimos 6 meses; em SC e na PB, a nota completa vai até 5 anos. Limite por conta: 30 consultas por minuto e 6 ao mesmo tempo, somando as duas rotas.

### CAR e ONR

```php
$car = $api->consultarCarImovel('SC-4200705-AB12AB12AB12AB12AB12AB12AB12AB12');
echo $car['imovel']['municipio'] ?? '', PHP_EOL;

// Imóveis do CAR num raio de 500 m, sem os polígonos
$entorno = $api->consultarCarEntorno(lat: -27.7116, lng: -49.3634, raioM: 500, geometriaSaida: 'nenhuma');

// Imóveis do CAR que cruzam um polígono (GeoJSON)
$cruzam = $api->consultarCarEntornoPorGeometria([
    'type' => 'Polygon',
    'coordinates' => [[[-49.3634, -27.7116], [-49.3600, -27.7116], [-49.3600, -27.7090], [-49.3634, -27.7116]]],
], bufferM: 100);

// Recibo de inscrição: caminho do arquivo ou bytes do PDF
$recibo = $api->lerReciboCar('/caminho/recibo.pdf');

// Registro de imóveis (ONR)
$onr = $api->consultarOnrImovel('cns-matricula', cns: '000000', matricula: '12345');
$cartorio = $api->consultarOnrCircunscricao(-27.7116, -49.3634);
```

Cada chamada é uma consulta cobrada. Documentação: [CAR](https://docs.fiscalapi.com.br/docs/car/imovel), [ONR](https://docs.fiscalapi.com.br/docs/onr/imovel). O polígono vai em `geometria` no POST; `geometriaSaida` (`completa` ou `nenhuma`) controla se o entorno devolve os polígonos. No modo por código, o CAR de referência abre a página 1 (que pode ter limite + 1 itens) e não se repete nas páginas seguintes.

### Perfil do produtor

```php
$perfil = $api->perfilProdutor(cpf: '12345678909');
```

### Triagem IBS/CBS do produtor rural

```php
$t = $api->triagemIbsCbsProdutor('529.982.247-25', 'compra_de_produtor'); // ou 'venda_de_insumo', 'cadastro'
echo $t['nivel'], ' ', $t['nivel_codigo'], ' ', $t['forca'], PHP_EOL; // ex.: 2 indicios_de_contribuinte moderado
foreach ($t['motivos'] as $m) {
    echo $m['texto'], ' (', $m['base_legal'], ', ', $m['data_referencia'], ')', PHP_EOL;
}
foreach ($t['pendencias'] as $p) {
    print_r($p['perguntas']); // o que perguntar ao produtor
}
echo $t['reverificar_em'], ' ', $t['aviso'], PHP_EOL;
```

O CPF vai no corpo, nunca na URL. Níveis: 1 `confirmado_pelo_produtor`, 2 `indicios_de_contribuinte`, 3 `indicios_de_nao_contribuinte`, 4 `sem_indicios_suficientes`. Com a `declaracao` do produtor (array com os nomes de campo da API), o nível 1 traz `condicao`, `condicao_desde` e `condicao_vigente`. As empresas em `empresas_compativeis` são compatíveis com o produtor, não um vínculo confirmado.

Triagem com evidência datada: não substitui o cadastro oficial. Cobra 20 créditos, mais 1 por empresa do produtor conferida no Simples Nacional (até 3); não cobra quando nada respondeu. Pode levar até 90 s. Limites por conta: 2.000 triagens por dia (`429 LIMITE_DIARIO_TRIAGEM`) e 3 ao mesmo tempo (`429 TRIAGENS_SIMULTANEAS`); esses dois não são repetidos pelo SDK.

## Status da fonte

Uma resposta `200` pode trazer `source_status.status` diferente de `success` (por exemplo, `timeout` quando o órgão não respondeu a tempo). Confira esse campo antes de concluir que o documento não tem registro.

## Erros

```php
use FiscalApiBr\Exception\{
    FiscalAPIException, AuthenticationException, InsufficientBalanceException,
    RateLimitException, BadRequestException, ServerException, APIConnectionException
};

try {
    $api->consultarIe('SP', cnpj: '12345678000195');
} catch (AuthenticationException $e) {
    // chave ausente, inválida ou revogada (401/403)
} catch (InsufficientBalanceException $e) {
    echo $e->getConsultasRestantes();    // plano ou saldo esgotado (402)
} catch (RateLimitException $e) {
    echo $e->getRetryAfter();            // limite por minuto do plano (429)
} catch (BadRequestException $e) {
    echo $e->errorCode, ': ', $e->getMessage(); // parâmetro ausente ou inválido (400/422)
} catch (FiscalAPIException $e) {
    echo $e->statusCode, ' ', $e->requestId;    // informe o requestId ao suporte
}
```

## Novas tentativas e timeout

```php
$api = new FiscalAPI('sua-chave', timeout: 200, maxRetries: 3);
```

- `429`: o SDK espera o tempo do cabeçalho `Retry-After` e tenta de novo (menos `NFSE_HOMOLOG_LIMITE`, o limite mensal de homologação).
- `500`, `502`, `503`, `504` e falhas de rede: novas tentativas com espera exponencial, **só em consultas GET**. POST, PUT, PATCH e DELETE (NF-e, cadastro no monitor, webhook) não são repetidos automaticamente; a exceção é `emitirNfse` e `substituirNfse` com `referencia` ou `$idempotencyKey`, que a API trata sem duplicar.
- Rotas de CAR e ONR: no máximo 1 nova tentativa em `503` (com `Retry-After`) e nenhuma no demonstrativo. Um `429` com código `LIMITE_DIARIO_*` ou `CONSULTAS_SIMULTANEAS` nunca é repetido.
- Algumas consultas (NF-e, SIGEF) podem levar até 3 minutos; o timeout padrão é 200 s. Ajuste também o `max_execution_time` do PHP, se for o caso.

## Links

- Documentação: [docs.fiscalapi.com.br](https://docs.fiscalapi.com.br)
- Guias (Excel, Google Sheets, n8n, Make, Power Automate, Python, Node.js, PHP): [docs.fiscalapi.com.br/docs/guias](https://docs.fiscalapi.com.br/docs/guias)
- Especificação OpenAPI: [docs.fiscalapi.com.br/openapi.json](https://docs.fiscalapi.com.br/openapi.json)
- Servidor MCP: [fiscalapi-br/fiscalapi-mcp](https://github.com/fiscalapi-br/fiscalapi-mcp)
- Para desenvolvedores: [fiscalapi.com.br/desenvolvedores](https://fiscalapi.com.br/desenvolvedores/)
- Painel: [app.fiscalapi.com.br](https://app.fiscalapi.com.br)
- Suporte: contato@fiscalapi.com.br

## Licença

MIT
