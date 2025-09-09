<?php

namespace App\Converter;

use App\DataType\DataTypeInterface;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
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
        $mainSchema = $this->schemaLocation . '/' . $this->dataType->getSchema();
        $catalog = $this->buildCatalog($this->schemaLocation);
        $mainSchemaDir = dirname($mainSchema);

        libxml_use_internal_errors(true);

        libxml_set_external_entity_loader(function ($public, $system, $context) use ($catalog, $mainSchemaDir) {
            if (isset($catalog[$system])) {
                return fopen($catalog[$system], 'r');
            }

            $baseDir = $mainSchemaDir;
            if (is_resource($context)) {
                $meta = stream_get_meta_data($context);
                if (!empty($meta['uri'])) {
                    $baseDir = dirname($meta['uri']);
                }
            }

            $candidate = $baseDir . '/' . $system;
            if (file_exists($candidate)) {
                return fopen($candidate, 'r');
            }

            // 3️⃣ fallback op absolute path
            if (file_exists($system)) {
                return fopen($system, 'r');
            }

            throw new RuntimeException("Failed to resolve schema reference: $system");
        });

        $reader = $this->service->getReader();
        $reader->xml($serializedData);
        $reader->setSchema($mainSchema);

        $result = $reader->parse();

        if (!$result) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            throw new LibXMLException($errors);
        }

        return $result['value'] ?? [];

    }

    private function buildCatalog(string $baseDir): array
    {
        $catalog = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.xsd')) {
                $key = $file->getFilename();
                $catalog[$key] = $file->getRealPath();
            }
        }

        return $catalog;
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
