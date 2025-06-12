<?php

namespace App\DataType;

class DataTypeLido implements DataTypeInterface
{
    private array $namespaceMap = [];

    private string $rootElement = '{http://www.lido-schema.org}lido';

    private string $schema = '/lido/1.1/lido-v1.1-public-beta.xsd';

    private array $catalog = [
        'http://schemas.opengis.net/gml/3.1.1/smil/smil20.xsd' => '/smil/2.0/smil20.xsd',
        'http://www.w3.org/1999/xlink.xsd' => '/xlink/1999/xlink.xsd',
        'http://www.w3.org/2001/xml.xsd' => '/xml/2001/xml.xsd',
        'http://schemas.opengis.net/gml/3.1.1/base/gml.xsd' => '/opengis/3.1.1/base/gml.xsd',
    ];

    public function getCatalog(): array
    {
        return $this->catalog;
    }

    public function getSchema(): string
    {
        return $this->schema;
    }

    public function getNamespaceMap(): array
    {
        return $this->namespaceMap;
    }

    public function getRootElement(): string
    {
        return $this->rootElement;
    }

    public function getObjectId($record): array
    {
        return array_values(array_filter(
            $record,
            fn ($entry) => $entry['name'] === '{http://www.lido-schema.org}objectPublishedID'
        ));
    }

    public function getRecordId($record): array
    {
        $result = [];

        foreach ($record as $entry) {
            if ($entry['name'] === '{http://www.lido-schema.org}lidoRecID') {
                $attributes = $entry['attributes'] ?? [];

                if (!isset($attributes['{http://www.lido-schema.org}pref']) || $attributes['{http://www.lido-schema.org}pref'] === 'preferred') {
                    $result[] = $entry['value'];
                }
            }
        }

        return $result;
    }
}
