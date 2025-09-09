<?php

namespace App\Converter;

use App\DataType\DataTypeInterface;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Sabre\Xml\Service as SabreService;
use Sabre\Xml\LibXMLException;
use SplFileInfo;

readonly class XMLConverterService implements ConverterServiceInterface
{
    private readonly SabreService $service;
    private readonly DataTypeInterface $dataType;
    private readonly string $schemaRoot;

    public function __construct(DataTypeInterface $dataType)
    {
        $this->dataType = $dataType;
        $this->service = new SabreService();
        $this->service->namespaceMap = $dataType->getNamespaceMap();

        $root = realpath(__DIR__ . '/../Resources/schemas');
        if ($root === false) {
            throw new RuntimeException('Schema root not found at ../Resources/schemas');
        }
        $this->schemaRoot = rtrim(str_replace('\\', '/', $root), '/') . '/';
    }

    public function read(string $serializedData): array
    {
        $mainSchema = $this->schemaRoot . ltrim($this->dataType->getSchema(), '/');
        $mainSchema = $this->normalizePath($mainSchema);

        if (!is_file($mainSchema)) {
            throw new RuntimeException("Main schema not found: $mainSchema");
        }

        $catalog = $this->buildCatalog($this->schemaRoot);

        libxml_use_internal_errors(true);

        libxml_set_external_entity_loader(function ($public, $system, $context) use ($catalog, $mainSchema) {
            $system = (string) $system;

            if (isset($catalog[$system]) && is_file($catalog[$system])) {
                return fopen($catalog[$system], 'r');
            }

            if (preg_match('~^https?://~i', $system)) {
                $mapped = $this->mapExternalUriToLocal($system);
                if ($mapped && is_file($mapped)) {
                    return fopen($mapped, 'r');
                }
            }

            $baseDir = dirname($mainSchema);
            if (\is_resource($context)) {
                $meta = @stream_get_meta_data($context);
                if (!empty($meta['uri'])) {
                    $baseDir = dirname($this->normalizePath($meta['uri']));
                }
            }
            $candidate = $this->normalizePath($baseDir . '/' . $system);
            if (is_file($candidate)) {
                return fopen($candidate, 'r');
            }

            $candidate = $this->normalizePath($this->schemaRoot . ltrim($system, '/'));
            if (is_file($candidate)) {
                return fopen($candidate, 'r');
            }

            $basename = basename($system);
            if (isset($catalog[$basename]) && is_file($catalog[$basename])) {
                return fopen($catalog[$basename], 'r');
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

    public function write(mixed $object): string
    {
        return $this->service->write($this->dataType->getRootElement(), $object);
    }

    public function getDataType(): DataTypeInterface
    {
        return $this->dataType;
    }

    private function buildCatalog(string $baseDir): array
    {
        $baseDir = rtrim(str_replace('\\', '/', $baseDir), '/') . '/';
        $catalog = [];

        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($it as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $abs = $this->normalizePath($file->getRealPath());
            if (!str_ends_with(strtolower($abs), '.xsd')) {
                continue;
            }

            $rel = ltrim(str_replace($baseDir, '', $abs), '/');
            $filename = $file->getFilename();

            $catalog[$filename] = $abs;
            $catalog[$rel] = $abs;

            if (preg_match('~^xml/(\d{4})/(.+\.xsd)$~i', $rel, $m)) {
                $url1 = "http://www.w3.org/{$m[1]}/{$m[2]}";
                $url2 = "https://www.w3.org/{$m[1]}/{$m[2]}";
                $catalog[$url1] = $abs;
                $catalog[$url2] = $abs;
            }
            if (preg_match('~^xlink/(\d{4})/(.+\.xsd)$~i', $rel, $m)) {
                $url1 = "http://www.w3.org/{$m[1]}/{$m[2]}";
                $url2 = "https://www.w3.org/{$m[1]}/{$m[2]}";
                $catalog[$url1] = $abs;
                $catalog[$url2] = $abs;
            }

            if (preg_match('~^opengis/([^/]+)/(.+)$~i', $rel, $m)) {
                $ver = $m[1];       // bv. 3.1.1
                $rest = $m[2];      // bv. base/gml.xsd
                $url1 = "http://schemas.opengis.net/gml/{$ver}/{$rest}";
                $url2 = "https://schemas.opengis.net/gml/{$ver}/{$rest}";
                $catalog[$url1] = $abs;
                $catalog[$url2] = $abs;
            }
        }

        return $catalog;
    }

    private function mapExternalUriToLocal(string $uri): ?string
    {
        $p = parse_url($uri);
        if (!$p || empty($p['host']) || empty($p['path'])) {
            return null;
        }
        $host = strtolower($p['host']);
        $path = ltrim($p['path'], '/');

        if ($host === 'www.w3.org') {
            // /2001/xml.xsd
            if (preg_match('~^(\d{4})/(.+\.xsd)$~i', $path, $m)) {
                $candidate = $this->schemaRoot . "xml/{$m[1]}/{$m[2]}";
                if (is_file($candidate)) return $this->normalizePath($candidate);
                $candidate = $this->schemaRoot . "xlink/{$m[1]}/{$m[2]}";
                if (is_file($candidate)) return $this->normalizePath($candidate);
            }
        }

        if ($host === 'schemas.opengis.net') {
            if (preg_match('~^gml/([^/]+)/(.+)$~i', $path, $m)) {
                $candidate = $this->schemaRoot . "opengis/{$m[1]}/{$m[2]}";
                if (is_file($candidate)) return $this->normalizePath($candidate);
            }
        }

        return null;
    }

    private function normalizePath(string $path): string
    {
        $real = realpath($path);
        return $real ? str_replace('\\', '/', $real) : str_replace('\\', '/', $path);
    }
}
