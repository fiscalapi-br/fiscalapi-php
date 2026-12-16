# Changelog

As versões seguem [SemVer](https://semver.org/lang/pt-BR/). Cada tag `vX.Y.Z` vira uma versão no Packagist.

## 0.9.0 (2026-12-16)

- Triagem IBS/CBS do produtor rural: `triagemIbsCbsProdutor($cpf, $finalidade, nome:, declaracao:)` (`POST /api/triagem-ibs-cbs-produtor`, CPF no corpo).
- Sem nova tentativa em `5xx` e falha de rede; o `429` `LIMITE_DIARIO_TRIAGEM` e `TRIAGENS_SIMULTANEAS` não é repetido.

## 0.8.0 (2026-11-30)

- CAR (Cadastro Ambiental Rural) e ONR (Registro de Imóveis), 9 rotas:
  - CAR: `consultarCarImovel`, `consultarCarEntorno` (por código, `lat`/`lng` ou `bbox`, com `geometriaSaida`), `consultarCarEntornoPorGeometria` (POST com o polígono), `consultarCarDemonstrativo`, `consultarCarMatriculas`;
  - `lerReciboCar`: envia o PDF do recibo como corpo cru (`Content-Type: application/pdf`) e recusa, antes de enviar, arquivo acima de 5 MB ou que não comece com `%PDF-`;
  - ONR: `consultarOnrImovel`, `consultarOnrEntorno`, `consultarOnrCircunscricao`.
- Novas tentativas nessas rotas: no máximo 1 em `503` (respeitando `Retry-After`), nenhuma no demonstrativo, e nunca em `429` com código `LIMITE_DIARIO_*` ou `CONSULTAS_SIMULTANEAS`.
- O código do erro vem de `title` (corpo `application/problem+json`), `error` ou `detail.title`, em todas as rotas.

## 0.7.0 (2026-11-22)

- Emissão de NFS-e Nacional (`/api/nfse`):
  - empresas: `criarEmpresaNfse`, `listarEmpresasNfse`, `obterEmpresaNfse`, `atualizarEmpresaNfse`;
  - certificado A1 em multipart: `enviarCertificadoNfse` (caminho, base64 ou bytes), `excluirCertificadoNfse`;
  - notas: `emitirNfse` (com `referencia` ou `$idempotencyKey`), `obterNfse`, `listarNfse` e `iterarNfse` (cursor), `cancelarNfse`, `substituirNfse`, `baixarXmlNfse`, `baixarPdfNfse`;
  - webhook: `configurarWebhookNfse`, `obterWebhookNfse`, `removerWebhookNfse`, `reenviarWebhookNfse`.
- `Webhook::verificarAssinatura` vale também para os avisos da emissão (mesmo esquema do Monitor de NF-e).
- `emitirNfse` e `substituirNfse` com chave de idempotência são repetidos em falha de rede e `5xx`; o `429` `NFSE_HOMOLOG_LIMITE` não é repetido.

## 0.6.0 (2026-11-21)

- Monitor de NF-e por chave (cadastro, listagem, detalhe e webhook) e `Webhook::verificarAssinatura`.
