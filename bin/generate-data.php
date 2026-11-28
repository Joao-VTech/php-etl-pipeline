<?php
declare(strict_types=1);

// Gera um CSV de pedidos com sujeira controlada. Uso: php bin/generate-data.php [linhas] [sujeira%] [semente]
$rows = (int) ($argv[1] ?? 5000);
$dirt = ((int) ($argv[2] ?? 18)) / 100;
mt_srand((int) ($argv[3] ?? 42));

$regions = ['Sudeste', 'Sul', 'Nordeste', 'Centro-Oeste', 'Norte'];
$products = [4200, 1300, 280, 120, 350];
$chance = fn (float $p): bool => mt_rand() / mt_getrandmax() < $p;

@mkdir(__DIR__ . '/../data', 0777, true);
$h = fopen(__DIR__ . '/../data/pedidos.csv', 'wb');
fputcsv($h, ['id', 'region', 'date', 'qty', 'price'], escape: '');

for ($i = 0; $i < $rows; $i++) {
    $m = mt_rand(1, 6); $d = mt_rand(1, 28);
    $row = [
        'P' . (1000 + $i),
        $regions[array_rand($regions)],
        mt_rand(0, 1) ? sprintf('2026-%02d-%02d', $m, $d) : sprintf('%02d/%02d/2026', $d, $m),
        (string) mt_rand(1, 5),
        (string) (int) ($products[array_rand($products)] * (0.9 + mt_rand() / mt_getrandmax() * 0.2)),
    ];
    if ($chance($dirt)) {
        match (mt_rand(0, 5)) {
            0 => $row[1] = ' ' . strtoupper($row[1]) . ' ',
            1 => $row[1] = strtolower($row[1]),
            2 => $row[3] = '',
            3 => $row[4] = '-' . $row[4],
            4 => $row[2] = '2026-02-31',
            5 => $row[1] = 'Exterior',
        };
    }
    fputcsv($h, $row, escape: '');
    if ($chance($dirt / 2)) {
        fputcsv($h, $row, escape: ''); // registro duplicado
    }
}
fclose($h);
echo "data/pedidos.csv gerado com $rows pedidos base\n";
