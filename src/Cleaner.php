<?php
declare(strict_types=1);

namespace Etl;

/** Padroniza os campos. Não rejeita nada: valores impossíveis viram null e o Validator decide. */
final class Cleaner
{
    /**
     * @param array<string,string> $raw
     * @return array{id:string,region:string,date:?string,qty:?int,price:?float}
     */
    public function clean(array $raw): array
    {
        $qty = trim($raw['qty'] ?? '');
        $price = trim($raw['price'] ?? '');

        return [
            'id' => trim($raw['id'] ?? ''),
            'region' => mb_convert_case(trim($raw['region'] ?? ''), MB_CASE_TITLE, 'UTF-8'),
            'date' => $this->date(trim($raw['date'] ?? '')),
            'qty' => ctype_digit($qty) ? (int) $qty : null,
            'price' => is_numeric($price) ? (float) $price : null,
        ];
    }

    /** Aceita AAAA-MM-DD e DD/MM/AAAA; devolve ISO ou null se a data não existir. */
    public function date(string $s): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $s, $m)) {
            [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }
        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }
}
