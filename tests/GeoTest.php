<?php

// Testes das rotas de CAR e ONR, sem rede externa, contra o servidor de eco local.
//   FISCALAPI_ECO_LOG=/tmp/eco.jsonl php -S 127.0.0.1:8765 tests/servidor-eco.php &
//   FISCALAPI_ECO_LOG=/tmp/eco.jsonl php tests/GeoTest.php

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

const CAR = 'SC-4200705-AB12AB12AB12AB12AB12AB12AB12AB12';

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

// ------------------------------------------------------------ rotas

$api->consultarCarImovel(CAR, forceFresh: true);
$api->consultarCarEntorno(codigo: CAR, raioM: 500, limite: 200, geometriaSaida: 'nenhuma');
$api->consultarCarEntorno(lat: -27.7116, lng: -49.3634, raioM: 300, pagina: 2);
$api->consultarCarEntorno(bbox: '-49.4,-27.8,-49.3,-27.7');
$poligono = ['type' => 'Polygon', 'coordinates' => [[[-49.3, -27.7], [-49.3, -27.71], [-49.31, -27.71], [-49.3, -27.7]]]];
$api->consultarCarEntornoPorGeometria($poligono, bufferM: 100, geometriaSaida: 'nenhuma');
$api->consultarCarDemonstrativo(CAR);
$api->consultarCarMatriculas(CAR, forceFresh: true);
$api->consultarOnrImovel('cns-matricula', cns: '000000', matricula: '12345');
$api->consultarOnrImovel('nome-imovel', valor: 'Sítio Exemplo');
$api->consultarOnrEntorno(lat: -27.7116, lng: -49.3634, raioM: 500, camadas: 'registro', geometriaPrecisa: true);
$api->consultarOnrCircunscricao(-27.7116, -49.3634);

$c = chamadas($log);
$rotas = array_map(static fn (array $x): string => $x['metodo'] . ' ' . $x['uri'], $c);
$esperado = [
    'GET /api/consultar-car-imovel?codigo=' . CAR . '&force_fresh=true',
    'GET /api/consultar-car-entorno?codigo=' . CAR . '&raio_m=500&limite=200&geometria_saida=nenhuma',
    'GET /api/consultar-car-entorno?lat=-27.7116&lng=-49.3634&raio_m=300&pagina=2',
    'GET /api/consultar-car-entorno?bbox=-49.4%2C-27.8%2C-49.3%2C-27.7',
    'POST /api/consultar-car-entorno',
    'GET /api/consultar-car-demonstrativo?codigo=' . CAR,
    'GET /api/consultar-car-matriculas?codigo=' . CAR . '&force_fresh=true',
    'GET /api/consultar-onr-imovel?tipo=cns-matricula&cns=000000&matricula=12345',
    'GET /api/consultar-onr-imovel?tipo=nome-imovel&valor=S%C3%ADtio%20Exemplo',
    'GET /api/consultar-onr-entorno?lat=-27.7116&lng=-49.3634&raio_m=500&camadas=registro&geometria_precisa=true',
    'GET /api/consultar-onr-circunscricao?lat=-27.7116&lng=-49.3634',
];
confere($rotas === $esperado, 'métodos, caminhos e query: ' . implode(' | ', array_diff($rotas, $esperado)));
confere(json_decode($c[4]['corpo'], true) === ['geometria' => $poligono, 'buffer_m' => 100, 'geometria_saida' => 'nenhuma'], 'corpo do entorno por geometria');
confere(str_starts_with($c[4]['headers']['content-type'] ?? '', 'application/json'), 'entorno por geometria manda JSON');
confere(($c[0]['headers']['x-api-key'] ?? null) === 'fapi_teste', 'cabeçalho X-API-Key');

// ------------------------------------------------------------ recibo

@unlink($log);
$pdf = "%PDF-1.4\n" . str_repeat('exemplo ', 40) . "\n%%EOF";
$api->lerReciboCar($pdf);
$tmp = tempnam(sys_get_temp_dir(), 'recibo');
file_put_contents($tmp, $pdf);
$api->lerReciboCar($tmp);
unlink($tmp);
$c = chamadas($log);
confere(\count($c) === 2 && $c[0]['metodo'] === 'POST' && $c[0]['uri'] === '/api/ler-recibo-car', 'recibo: POST /api/ler-recibo-car');
confere(($c[0]['headers']['content-type'] ?? null) === 'application/pdf', 'recibo: Content-Type application/pdf');
confere($c[0]['corpo'] === $pdf && $c[1]['corpo'] === $pdf, 'recibo: corpo cru, bytes iguais (bytes e caminho)');
confere((int) ($c[0]['headers']['content-length'] ?? 0) === \strlen($pdf), 'recibo: Content-Length do PDF');

@unlink($log);
confere(lancou(static fn () => $api->lerReciboCar('PK' . str_repeat('x', 100)), \InvalidArgumentException::class), 'recibo: recusa sem %PDF-');
confere(lancou(static fn () => $api->lerReciboCar('%PDF-' . str_repeat('x', FiscalAPI::RECIBO_CAR_MAX_BYTES)), \InvalidArgumentException::class), 'recibo: recusa acima de 5 MB');
$grande = tempnam(sys_get_temp_dir(), 'recibo');
file_put_contents($grande, '%PDF-' . str_repeat('x', FiscalAPI::RECIBO_CAR_MAX_BYTES));
confere(lancou(static fn () => $api->lerReciboCar($grande), \InvalidArgumentException::class), 'recibo: arquivo acima de 5 MB recusado pelo tamanho');
unlink($grande);
confere(lancou(static fn () => $api->consultarCarImovel('  '), \InvalidArgumentException::class), 'recusa código vazio');
confere(lancou(static fn () => $api->consultarCarEntorno(codigo: CAR, geometriaSaida: 'parcial'), \InvalidArgumentException::class), 'recusa geometriaSaida inválida');
confere(chamadas($log) === [], 'nada enviado quando a validação falha');

// ------------------------------------------------------------ novas tentativas

$apiR = static fn (string $prefixo): FiscalAPI => new FiscalAPI('fapi_teste', baseUrl: $base . $prefixo, maxRetries: 3);

@unlink($log);
confere(lancou(static fn () => $apiR('/sempre503')->consultarCarImovel(CAR), ServerException::class), '503 lança ServerException');
confere(\count(chamadas($log)) === 2, '503 em rota geo: 1 nova tentativa (2 chamadas)');

@unlink($log);
confere(lancou(static fn () => $apiR('/sempre503')->consultarCarEntornoPorGeometria($poligono), ServerException::class), '503 no POST do entorno lança');
confere(\count(chamadas($log)) === 2, '503 no POST do entorno: 1 nova tentativa');

@unlink($log);
confere(lancou(static fn () => $apiR('/sempre503')->lerReciboCar($pdf), ServerException::class), '503 do recibo lança');
confere(\count(chamadas($log)) === 2, '503 do recibo: 1 nova tentativa');

@unlink($log);
confere(lancou(static fn () => $apiR('/sempre503')->consultarCarDemonstrativo(CAR), ServerException::class), '503 do demonstrativo lança');
confere(\count(chamadas($log)) === 1, '503 no demonstrativo: 0 novas tentativas (1 chamada)');

@unlink($log);
try {
    $apiR('/lim-diario')->consultarCarDemonstrativo(CAR);
    confere(false, '429 LIMITE_DIARIO lança RateLimitException');
} catch (RateLimitException $e) {
    confere($e->statusCode === 429 && $e->errorCode === 'LIMITE_DIARIO_DEMONSTRATIVO', '429 LIMITE_DIARIO lança com o código');
}
confere(\count(chamadas($log)) === 1, '429 LIMITE_DIARIO_*: não repete (1 chamada)');

@unlink($log);
confere(lancou(static fn () => $apiR('/simultaneas')->consultarCarEntorno(codigo: CAR), RateLimitException::class), '429 CONSULTAS_SIMULTANEAS lança');
confere(\count(chamadas($log)) === 1, '429 CONSULTAS_SIMULTANEAS: não repete (1 chamada)');

@unlink($log);
confere(lancou(static fn () => $apiR('/outro429')->consultarOnrCircunscricao(-27.7116, -49.3634), RateLimitException::class), 'outro 429 lança');
confere(\count(chamadas($log)) === 4, 'outro 429: repete como no resto do SDK (4 chamadas)');

echo $falhas === 0 ? PHP_EOL . 'todos os testes passaram' . PHP_EOL : PHP_EOL . "{$falhas} falha(s)" . PHP_EOL;
exit($falhas === 0 ? 0 : 1);
