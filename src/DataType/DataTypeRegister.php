<?php

namespace App\DataType;

/**
 * Register voor beschikbare datatypes binnen de datahub.
 *
 * Deze datatypes zijn momenteel geïmplementeerd:
 *  - LIDO XML http://www.lido-schema.org
 */
class DataTypeRegister implements DataTypeRegisterInterface
{
    private array $dataTypes;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->dataTypes = [
            'lido' => DataTypeLido::class,
            'lidoxml' => DataTypeLido::class,
            // 'marcxml' => DataTypeMARCXml::class,
            // 'dc' => DataTypeDublinCore::class,
        ];
    }

    /**
     * Haalt de datatype-klasse op op basis van een ID.
     */
    public function getDataType(string $id): ?string
    {
        return $this->dataTypes[$id] ?? null;
    }
}
