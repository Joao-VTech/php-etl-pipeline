<?php
declare(strict_types=1);

namespace Etl;

/** Aplica as regras de negócio e devolve o motivo da rejeição, ou null se o registro é válido. */
final class Validator
{
    public const REGIONS = ['Sudeste', 'Sul', 'Nordeste', 'Centro-Oeste', 'Norte'];

    /** @param array{id:string,region:string,date:?string,qty:?int,price:?float} $row */
    public function reason(array $row): ?string
    {
        return match (true) {
            $row['id'] === '' => 'id_ausente',
            $row['qty'] === null || $row['qty'] < 1 => 'quantidade_invalida',
            $row['price'] === null || $row['price'] <= 0 => 'preco_invalido',
            $row['date'] === null => 'data_invalida',
            !in_array($row['region'], self::REGIONS, true) => 'regiao_desconhecida',
            default => null,
        };
    }
}
