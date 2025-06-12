<?php

namespace App\DataType;

/**
 * Interface voor DataTypeRegister.
 */
interface DataTypeRegisterInterface
{
    /**
     * Haalt het datatype op uit een lijst van beschikbare en geregistreerde datatypes.
     */
    public function getDataType(string $id): ?string;
}
