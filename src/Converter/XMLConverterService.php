<?php

namespace App\Converter;

use App\DataType\DataTypeInterface;
use Sabre\Xml\Service as SabreService;
use Sabre\Xml\LibXMLException;

readonly class XMLConverterService implements ConverterServiceInterface
{
    private readonly SabreService $service;
    private readonly DataTypeInterface $dataType;
    private readonly string $schemaLocation;

    public function __construct(DataTypeInterface $dataType)
    {
        $this->dataType = $dataType;
        $this->service = new SabreService();
        $this->service->namespaceMap = $dataType->getNamespaceMap();
        $this->schemaLocation = __DIR__ . '/../Resources/schemas';
    }

    public function read(string $serializedData): array
    {
        $catalog = $this->prepareCatalog($this->dataType->getCatalog());
        $schema = $this->schemaLocation . $this->dataType->getSchema();

        $useInternalErrorsPreviousState = libxml_use_internal_errors(true);
        $disableEntityLoaderPreviousState = libxml_disable_entity_loader(false);

        try {
            if (!empty($catalog)) {
                libxml_set_external_entity_loader(function ($public, $system, $context) use ($catalog) {
                    return $catalog[$system] ?? throw new \RuntimeException("Failed to resolve schema reference: $system");
                });
            }

            $reader = $this->service->getReader();
            $reader->xml($serializedData);
            $reader->setSchema($schema);

            $result = $reader->parse();

            if (!$result) {
                $errors = libxml_get_errors();
                libxml_clear_errors();
                throw new LibXMLException($errors);
            }

            return $result['value'] ?? [];

        } finally {
            register_shutdown_function('libxml_use_internal_errors', $useInternalErrorsPreviousState);
            register_shutdown_function('libxml_disable_entity_loader', $disableEntityLoaderPreviousState);
        }
    }

    public function write(mixed $object): string
    {
        return $this->service->write($this->dataType->getRootElement(), $object);
    }

    public function getDataType(): DataTypeInterface
    {
        return $this->dataType;
    }

    private function prepareCatalog(array $catalog): array
    {
        $resolved = [];

        foreach ($catalog as $uri => $relativePath) {
            $path = $this->schemaLocation . $relativePath;
            if (!file_exists($path)) {
                throw new \RuntimeException("Catalog reference not found: $path");
            }
            $resolved[$uri] = $path;
        }

        return $resolved;
    }
}
