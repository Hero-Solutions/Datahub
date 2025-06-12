<?php

namespace App\Builder;

use App\Converter\ConverterServiceInterface;

interface ConverterFactoryInterface
{
    /**
     * Stel de converter in op basis van het opgegeven datatype.
     */
    public function setConverter(string $dataType): void;

    /**
     * Haal de juiste converter op.
     */
    public function getConverter(): ConverterServiceInterface;
}
