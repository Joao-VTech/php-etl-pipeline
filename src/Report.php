<?php
declare(strict_types=1);

namespace Etl;

final class Report
{
    public int $extracted = 0;
    public int $loaded = 0;
    public int $duplicates = 0;
    /** @var array<string,int> motivo => quantidade */
    public array $rejected = [];
    /** @var array<string,float> */
    public array $revenueByRegion = [];

    public function rejectedTotal(): int
    {
        return array_sum($this->rejected);
    }

    public function totalRevenue(): float
    {
        return array_sum($this->revenueByRegion);
    }

    public function render(): string
    {
        $out = sprintf("Extraídos: %d\nCarregados: %d\nRejeitados: %d\nDuplicados: %d\n", $this->extracted, $this->loaded, $this->rejectedTotal(), $this->duplicates);
        if ($this->rejected) {
            $out .= "\nMotivos de rejeição:\n";
            foreach ($this->rejected as $reason => $n) { $out .= sprintf("  %-22s %d\n", $reason, $n); }
        }
        $out .= "\nReceita por região:\n";
        foreach ($this->revenueByRegion as $region => $v) { $out .= sprintf("  %-14s R$ %s\n", $region, number_format($v, 2, ',', '.')); }
        return $out . sprintf("  %-14s R$ %s\n", 'TOTAL', number_format($this->totalRevenue(), 2, ',', '.'));
    }
}
