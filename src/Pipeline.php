<?php
declare(strict_types=1);

namespace Etl;

/**
 * Extrai → limpa → valida → remove duplicatas → agrega.
 * Os registros bons e os rejeitados saem por callbacks, então o chamador decide onde gravar.
 */
final class Pipeline
{
    public function __construct(
        private Cleaner $cleaner = new Cleaner(),
        private Validator $validator = new Validator(),
    ) {}

    /**
     * @param iterable<int, array<string,string>> $rows linha => registro bruto
     * @param null|callable(array<string,mixed>):void $onAccepted
     * @param null|callable(int,array<string,string>,string):void $onRejected linha, bruto, motivo
     */
    public function run(iterable $rows, ?callable $onAccepted = null, ?callable $onRejected = null): Report
    {
        $report = new Report();
        $seen = [];

        foreach ($rows as $line => $raw) {
            $report->extracted++;
            $row = $this->cleaner->clean($raw);

            $reason = $this->validator->reason($row);
            if ($reason !== null) {
                $report->rejected[$reason] = ($report->rejected[$reason] ?? 0) + 1;
                if ($onRejected) { $onRejected($line, $raw, $reason); }
                continue;
            }

            if (isset($seen[$row['id']])) {
                $report->duplicates++;
                if ($onRejected) { $onRejected($line, $raw, 'duplicado'); }
                continue;
            }
            $seen[$row['id']] = true;

            $row['revenue'] = round($row['qty'] * $row['price'], 2);
            $report->loaded++;
            $report->revenueByRegion[$row['region']] = ($report->revenueByRegion[$row['region']] ?? 0.0) + $row['revenue'];
            if ($onAccepted) { $onAccepted($row); }
        }

        arsort($report->revenueByRegion);
        arsort($report->rejected);
        return $report;
    }
}
