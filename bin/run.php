<?php
declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use Etl\{CsvExtractor, Pipeline};

// Uso: php bin/run.php [arquivo.csv]
$input = $argv[1] ?? __DIR__ . '/../data/pedidos.csv';
$outDir = __DIR__ . '/../out';
@mkdir($outDir, 0777, true);

$clean = fopen("$outDir/pedidos_limpos.csv", 'wb');
$rejected = fopen("$outDir/rejeitados.csv", 'wb');
fputcsv($clean, ['id', 'region', 'date', 'qty', 'price', 'revenue'], escape: '');
fputcsv($rejected, ['line', 'reason', 'id', 'region', 'date', 'qty', 'price'], escape: '');

$report = (new Pipeline())->run(
    (new CsvExtractor($input))->rows(),
    fn (array $r) => fputcsv($clean, [$r['id'], $r['region'], $r['date'], $r['qty'], $r['price'], $r['revenue']], escape: ''),
    fn (int $line, array $raw, string $why) => fputcsv($rejected, [$line, $why, ...array_values($raw)], escape: ''),
);

fclose($clean);
fclose($rejected);
echo $report->render();
echo "\nSaídas: out/pedidos_limpos.csv e out/rejeitados.csv\n";
