<?php

// Testes da triagem IBS/CBS do produtor rural, sem rede externa, contra o servidor de eco local.
//   FISCALAPI_ECO_LOG=/tmp/eco.jsonl php -S 127.0.0.1:8765 tests/servidor-eco.php &
//   FISCALAPI_ECO_LOG=/tmp/eco.jsonl php tests/TriagemTest.php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use FiscalApiBr\Exception\RateLimitException;
use FiscalApiBr\Exception\ServerException;
use FiscalApiBr\FiscalAPI;

$falhas = 0;
function confere(bool $ok, string $nome): void
{
    global $falhas;
    echo ($ok ? 'ok   ' : 'FALHA ') . $nome . PHP_EOL;
    if (!$ok) {
        $falhas++;
    }
}

function lancou(callable $fn, string $classe): bool
{
    try {
        $fn();
    } catch (\Throwable $e) {
        return $e instanceof $classe;
    }
    return false;
}

// CPF fictício com dígito verificador válido.
const CPF = '529.982.247-25';

$log = (string) getenv('FISCALAPI_ECO_LOG');
$base = getenv('FISCALAPI_ECO_URL') ?: 'http://127.0.0.1:8765';

/** @return list<array<string, mixed>> */
function chamadas(string $log): array
{
    $linhas = array_values(array_filter(explode("\n", (string) @file_get_contents($log))));
    return array_map(static fn (string $l): array => json_decode($l, true), $linhas);
}

@unlink($log);
$api = new FiscalAPI('fapi_teste', baseUrl: $base, maxRetries: 3);
$apiR = static fn (string $prefixo): FiscalAPI => new FiscalAPI('fapi_teste', baseUrl: $base . $prefixo, maxRetries: 3);

// ------------------------------------------------------------ corpo

$api->triagemIbsCbsProdutor(CPF, 'compra_de_produtor', nome: ' Produtor Exemplo ');
$declaracao = [
    'modelo_versao' => 'v1',
    'data' => '2026-12-10',
    'ano' => 2027,
    'optou' => false,
    'receita_2024_acima_do_limite' => false,
    'acumulado_ano' => '120000.00',
    'integracao' => false,
    'tem_cnpj_pf' => false,
];
$api->triagemIbsCbsProdutor(CPF, 'cadastro', declaracao: $declaracao);

$c = chamadas($log);
confere(\count($c) === 2 && $c[0]['metodo'] === 'POST' && $c[0]['uri'] === '/api/triagem-ibs-cbs-produtor', 'POST /api/triagem-ibs-cbs-produtor, sem query');
confere(json_decode($c[0]['corpo'], true) === ['cpf' => '52998224725', 'finalidade' => 'compra_de_produtor', 'nome' => 'Produtor Exemplo'], 'CPF só no corpo, sem pontuação');
confere(json_decode($c[1]['corpo'], true) === ['cpf' => '52998224725', 'finalidade' => 'cadastro', 'declaracao' => $declaracao], 'declaração vai como está');
confere(str_starts_with($c[0]['headers']['content-type'] ?? '', 'application/json'), 'manda JSON');
confere(($c[0]['headers']['x-api-key'] ?? null) === 'fapi_teste', 'cabeçalho X-API-Key');

// ------------------------------------------------------------ validação

@unlink($log);
confere(lancou(static fn () => $api->triagemIbsCbsProdutor('', 'cadastro'), \InvalidArgumentException::class), 'recusa CPF vazio');
confere(lancou(static fn () => $api->triagemIbsCbsProdutor(CPF, 'outra'), \InvalidArgumentException::class), 'recusa finalidade inválida');
confere(chamadas($log) === [], 'nada enviado quando a validação falha');

// ------------------------------------------------------------ novas tentativas

@unlink($log);
confere(lancou(static fn () => $apiR('/lim-triagem')->triagemIbsCbsProdutor(CPF, 'cadastro'), RateLimitException::class), '429 LIMITE_DIARIO_TRIAGEM lança');
confere(\count(chamadas($log)) === 1, '429 LIMITE_DIARIO_TRIAGEM: não repete (1 chamada)');

@unlink($log);
confere(lancou(static fn () => $apiR('/triagens-simultaneas')->triagemIbsCbsProdutor(CPF, 'cadastro'), RateLimitException::class), '429 TRIAGENS_SIMULTANEAS lança');
confere(\count(chamadas($log)) === 1, '429 TRIAGENS_SIMULTANEAS: não repete (1 chamada)');

@unlink($log);
confere(lancou(static fn () => $apiR('/outro429')->triagemIbsCbsProdutor(CPF, 'cadastro'), RateLimitException::class), 'outro 429 lança');
confere(\count(chamadas($log)) === 4, 'outro 429: repete como no resto do SDK (4 chamadas)');

@unlink($log);
confere(lancou(static fn () => $apiR('/sempre503')->triagemIbsCbsProdutor(CPF, 'cadastro'), ServerException::class), '503 lança ServerException');
confere(\count(chamadas($log)) === 1, '503: não repete (1 chamada)');

echo $falhas === 0 ? PHP_EOL . 'todos os testes passaram' . PHP_EOL : PHP_EOL . "{$falhas} falha(s)" . PHP_EOL;
exit($falhas === 0 ? 0 : 1);
