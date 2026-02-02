<?php

namespace App\DataType;

use App\Util\XPathUtil;
use DOMDocument;
use DOMXPath;

class DataTypeLido implements DataTypeInterface
{
    private array $namespaceMap = [
        'http://www.w3.org/XML/1998/namespace' => 'xml',
        'http://www.w3.org/2001/XMLSchema' => 'xsd',
        'http://www.lido-schema.org' => 'lido',
        'http://www.opengis.net/gml' => 'gml',
        'http://www.mda.org.uk/spectrumXML/Documentation' => 'doc',
        'http://www.w3.org/2001/XMLSchema-instance' => 'xsi'
    ];

    private string $rootElement = '{http://www.lido-schema.org}lido';

    private array $catalog = [
        'http://schemas.opengis.net/gml/3.1.1/smil/smil20.xsd' => '/smil/2.0/smil20.xsd',
        'http://www.w3.org/1999/xlink.xsd' => '/xlink/1999/xlink.xsd',
        'http://www.w3.org/2001/xml.xsd' => '/xml/2001/xml.xsd',
        'http://schemas.opengis.net/gml/3.1.1/base/gml.xsd' => '/opengis/3.1.1/base/gml.xsd',
    ];

    private string $schema = '/lido/1.1/lido-v1.1-public-beta.xsd';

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

    public function getObjectId(string $variantXML, string $xpath): array
    {
        $result = [];
        $domDoc = new DOMDocument();
        $domDoc->loadXML($variantXML);
        $domXpath = new DOMXPath($domDoc);

        $query = XPathUtil::buildXPath($xpath, 'lido');

        $nodes = $domXpath->query($query);
        if ($nodes->length > 0) {
            foreach ($nodes as $node) {
                $value = $node->nodeValue;
                if (!empty($value) && $value !== 'n/a') {
                    $result[] = $value;
                }
            }
        }
        return $result;
    }

}
