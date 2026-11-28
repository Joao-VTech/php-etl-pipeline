<?php
declare(strict_types=1);

namespace Etl;

use RuntimeException;

/** Lê o CSV linha a linha (generator), então o uso de memória não cresce com o arquivo. */
final class CsvExtractor
{
    public function __construct(private string $path) {}

    /** @return \Generator<int, array<string,string>> linha do arquivo => registro */
    public function rows(): \Generator
    {
        $h = fopen($this->path, 'rb');
        if ($h === false) {
            throw new RuntimeException("não foi possível abrir {$this->path}");
        }
        try {
            $header = fgetcsv($h, escape: '');
            $line = 1;
            while (($cols = fgetcsv($h, escape: '')) !== false) {
                $line++;
                if ($cols === [null]) {
                    continue; // linha em branco
                }
                $cols = array_pad($cols, count($header), '');
                yield $line => array_combine($header, array_slice($cols, 0, count($header)));
            }
        } finally {
            fclose($h);
        }
    }
}
