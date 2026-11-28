<?php
declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use Etl\{Cleaner, CsvExtractor, Pipeline, Validator};

$tests = [];
function test(string $name, callable $fn): void { global $tests; $tests[$name] = $fn; }
function same(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf('%s esperado %s, recebido %s', $msg, var_export($expected, true), var_export($actual, true)));
    }
}
function raw(string $id, string $region = 'Sul', string $date = '2026-03-10', string $qty = '2', string $price = '100'): array
{
    return ['id' => $id, 'region' => $region, 'date' => $date, 'qty' => $qty, 'price' => $price];
}

test('cleaner: normaliza região com espaços e caixa', function () {
    $c = new Cleaner();
    same('Sudeste', $c->clean(raw('1', ' SUDESTE '))['region']);
    same('Centro-Oeste', $c->clean(raw('1', 'centro-oeste'))['region']);
});
test('cleaner: aceita os dois formatos de data e converte para ISO', function () {
    $c = new Cleaner();
    same('2026-03-14', $c->date('14/03/2026'));
    same('2026-03-14', $c->date('2026-03-14'));
});
test('cleaner: data inexistente vira null', function () {
    $c = new Cleaner();
    same(null, $c->date('2026-02-31'));
    same(null, $c->date('31/04/2026'));
    same(null, $c->date('ontem'));
});
test('cleaner: quantidade vazia ou preço negativo não quebram', function () {
    $r = (new Cleaner())->clean(raw('1', 'Sul', '2026-03-10', '', '-5'));
    same(null, $r['qty']);
    same(-5.0, $r['price']);
});
test('validator: motivo de cada regra', function () {
    $c = new Cleaner(); $v = new Validator();
    same(null, $v->reason($c->clean(raw('1'))));
    same('quantidade_invalida', $v->reason($c->clean(raw('1', 'Sul', '2026-03-10', ''))));
    same('preco_invalido', $v->reason($c->clean(raw('1', 'Sul', '2026-03-10', '1', '-5'))));
    same('data_invalida', $v->reason($c->clean(raw('1', 'Sul', '2026-02-31'))));
    same('regiao_desconhecida', $v->reason($c->clean(raw('1', 'Exterior'))));
    same('id_ausente', $v->reason($c->clean(raw(''))));
});
test('pipeline: conta carregados, rejeitados e duplicados', function () {
    $rows = [
        1 => raw('A'), 2 => raw('B', ' norte '), 3 => raw('A'),            // A duplicado
        4 => raw('C', 'Sul', '2026-03-10', ''), 5 => raw('D', 'Marte'),
    ];
    $r = (new Pipeline())->run($rows);
    same(5, $r->extracted);
    same(2, $r->loaded);
    same(1, $r->duplicates);
    same(2, $r->rejectedTotal());
});
test('pipeline: receita = qtd x preço, agregada por região', function () {
    $r = (new Pipeline())->run([
        1 => raw('A', 'Sul', '2026-03-10', '2', '100'),
        2 => raw('B', 'sul', '2026-03-11', '3', '50.5'),
        3 => raw('C', 'Norte', '2026-03-12', '1', '10'),
    ]);
    same(351.5, $r->revenueByRegion['Sul']);
    same(10.0, $r->revenueByRegion['Norte']);
    same(361.5, $r->totalRevenue());
});
test('pipeline: duplicata de registro inválido não conta como duplicata', function () {
    $r = (new Pipeline())->run([1 => raw('A', 'Marte'), 2 => raw('A', 'Marte')]);
    same(0, $r->duplicates);
    same(2, $r->rejectedTotal());
});
test('pipeline: callback de rejeitados recebe linha e motivo', function () {
    $got = [];
    (new Pipeline())->run([7 => raw('A', 'Marte')], null, function (int $line, array $raw, string $why) use (&$got) { $got = [$line, $why]; });
    same([7, 'regiao_desconhecida'], $got);
});
test('extractor: lê CSV com número de linha e ignora linhas em branco', function () {
    $f = tempnam(sys_get_temp_dir(), 'etl');
    file_put_contents($f, "id,region,date,qty,price\nA,Sul,2026-03-10,1,10\n\nB,Norte,2026-03-11,2,20\n");
    $rows = iterator_to_array((new CsvExtractor($f))->rows());
    unlink($f);
    same([2, 4], array_keys($rows));
    same('Norte', $rows[4]['region']);
});

$failed = 0;
foreach ($tests as $name => $fn) {
    try { $fn(); echo "  ok   $name\n"; }
    catch (Throwable $e) { $failed++; echo "  FAIL $name\n       {$e->getMessage()}\n"; }
}
printf("\n%d testes, %d falhas\n", count($tests), $failed);
exit($failed > 0 ? 1 : 0);
