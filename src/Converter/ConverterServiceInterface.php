<?php

namespace App\Converter;

use App\DataType\DataTypeInterface;

interface ConverterServiceInterface
{
    /**
     * Converteer en valideer een string van geserialiseerde data naar een object.
     */
    public function read(string $serializedData): mixed;

    /**
     * Converteer een object naar een geserialiseerde string.
     */
    public function write(mixed $object): string;

    /**
     * Haal de DataType-definitie op van de converter instantie.
     */
    public function getDataType(): DataTypeInterface;
}
