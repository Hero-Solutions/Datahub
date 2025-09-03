<?php

namespace App\Controller;

use App\Builder\ConverterFactory;
use App\Document\Record;
use App\Document\Set;
use App\Repository\RecordRepository;
use App\Repository\SetRepository;
use Doctrine\ODM\MongoDB\DocumentManager;
use DOMDocument;
use DOMXPath;
use Exception;
use Hateoas\HateoasBuilder;
use Hateoas\Representation\CollectionRepresentation;
use Hateoas\Representation\OffsetRepresentation;
use JMS\Serializer\SerializationContext;
use Psr\Log\LoggerInterface;
use SimpleXMLElement;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use FOS\RestBundle\Controller\Annotations as FOS;
use FOS\RestBundle\Request\ParamFetcherInterface;
use JMS\Serializer\SerializerInterface;

class RecordController extends AbstractController
{
    private RecordRepository $recordRepository;
    private DocumentManager $dm;
    private SerializerInterface $serializer;
    private ConverterFactory $converterFactory;
    private SetRepository $setRepository;
    private LoggerInterface $logger;

    public function __construct(
        RecordRepository $recordRepository,
        DocumentManager $dm,
        SerializerInterface $serializer,
        ConverterFactory $converterFactory,
        SetRepository $setRepository,
        LoggerInterface $logger
    )
    {
        $this->recordRepository = $recordRepository;
        $this->dm = $dm;
        $this->serializer = $serializer;
        $this->converterFactory = $converterFactory;
        $this->setRepository = $setRepository;
        $this->logger = $logger;
    }

    #[FOS\Get('/api/v1/data.{_format}', name: 'get_records', requirements: ['format' => 'json|xml|lidoxml'])]
    #[FOS\View(serializerGroups: ['list'], serializerEnableMaxDepthChecks: true)]
    public function cgetRecordsAction(Request $request, $_format): Response
    {
        $offset = max(0, (int) $request->query->get('offset', 0));
        $limit = (int) $request->query->get('limit', 25);

        // Sanity checks
        if ($limit < 1) {
            return new Response('Limit must be greater than 0.', Response::HTTP_BAD_REQUEST);
        }

        $limit = min($limit, 100); // Avoid massive queries
        $records = $this->recordRepository->findBy([], null, $limit, $offset);
        $total = $this->recordRepository->count();

        foreach ($records as $record) {
            $record->setJson(json_decode($record->getJson(), true));
        }

        $offsetCollection = new OffsetRepresentation(
            new CollectionRepresentation($records, 'records'),
            'get_records',
            [ '_format' => $_format ],
            $offset,
            $limit,
            $total
        );

        $context = SerializationContext::create()->setGroups(['Default', 'json']);
        $json = $this->serializer->serialize($offsetCollection, 'json', $context);

        return new Response($json, Response::HTTP_OK, ['Content-Type' => 'application/hal+json']);
    }

    #[FOS\Get('/api/v1/data/{recordIds}', requirements: ['recordIds' => '.+?'])]
    #[FOS\View(serializerGroups: ['single'], serializerEnableMaxDepthChecks: true)]
    public function getRecordAction(Request $request, Record $record): Response
    {
        if ($request->getRequestFormat() === 'xml') {
            return new Response($record->getRaw(), Response::HTTP_OK, ['Content-Type' => 'application/xml']);
        }

        $record->setJson(json_decode($record->getJson(), true));

        $hateoas = HateoasBuilder::create()->build();
        $context = SerializationContext::create()->setGroups(['json']);
        $json = $hateoas->serialize($record, 'json', $context);

        return new Response($json, Response::HTTP_OK, ['Content-Type' => 'application/hal+json']);
    }

    #[FOS\Post('/api/v1/data')]
    #[FOS\View(statusCode: 201, serializerGroups: ['single'], serializerEnableMaxDepthChecks: true)]
    public function postRecordAction(ParamFetcherInterface $paramFetcher, Request $request): Response
    {
        $data = $request->request->all();
        if (empty($data)) {
            throw new UnprocessableEntityHttpException('No record was provided.');
        }

        $dataType = $this->converterFactory->getConverter()->getDataType();
        $dataPids = $dataType->getRecordId($data);
        $objectPids = $dataType->getObjectId($data);

        $variantJSON = json_encode($data);
        $variantXML = $request->getContent();
        $dataPid = $dataPids[0];

        if ($this->recordRepository->findOneByProperty('recordIds', $dataPid)) {
            throw new ConflictHttpException('Record with this ID already exists.');
        }

        $record = new Record();
        $record->setSets($this->extractSetsFromRecord($variantXML));
        $record->setRecordIds($dataPids);
        $record->setObjectIds($objectPids);
        $record->setRaw($variantXML);
        $record->setJson($variantJSON);

        $this->dm->persist($record);
        $this->dm->flush();

        return new Response('', Response::HTTP_CREATED, [
            'Location' => $request->getPathInfo() . '/' . urlencode($dataPid)
        ]);
    }

    #[FOS\Put('/api/v1/data/{id}', requirements: ['id' => '.+?'])]
    #[FOS\View(serializerGroups: ['single'], serializerEnableMaxDepthChecks: true)]
    public function putRecordAction(Request $request, string $id): Response
    {
        $rawContent = $request->getContent();
        $contentType = $request->headers->get('Content-Type');

        $this->logger->info('Headers: ' . $request->headers);
        $this->logger->info('Content: ' . $request->getContent());

        if (str_contains($contentType, 'xml')) {
            $recordData = $this->parseXmlToArrayWithNamespaces($rawContent);
        } elseif (str_contains($contentType, 'json')) {
            $recordData = json_decode($rawContent, true);
        } else {
            $recordData = $request->request->all();
        }

        if (empty($recordData)) {
            throw new UnprocessableEntityHttpException('No record was provided.');
        }

        $dataType = $this->converterFactory->getConverter()->getDataType();
        $recordIds = $dataType->getRecordId($recordData);
        $objectIds = $dataType->getObjectId($recordData);

        $variantJSON = json_encode($recordData);
        $variantXML = preg_replace(
            '/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xED[\xA0-\xBF].|\xEF\xBF[\xBE\xBF]/',
            "\xEF\xBF\xBD",
            $request->getContent()
        );

        $record = $this->recordRepository->findOneByProperty('recordIds', $id);

        if (!$record instanceof Record) {
            $record = new Record();
            $record->setRecordIds($recordIds);
            $record->setObjectIds($objectIds);
            $record->setSets($this->extractSetsFromRecord($variantXML));
            $record->setRaw($variantXML);
            $record->setJson($variantJSON);
            $this->dm->persist($record);
            $this->dm->flush();

            return new Response('', Response::HTTP_CREATED);
        }

        $record->setRecordIds($recordIds);
        $record->setObjectIds($objectIds);
        $record->setSets($this->extractSetsFromRecord($variantXML));
        $record->setRaw($variantXML);
        $record->setJson($variantJSON);
        $this->dm->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    #[FOS\Delete('/api/v1/data/{recordIds}', requirements: ['recordIds' => '.+?'])]
    #[FOS\View(statusCode: 204)]
    public function deleteRecordAction(Request $request, Record $record): Response
    {
        $this->dm->remove($record);
        $this->dm->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    private function extractSetsFromRecord(string $variantXML): array
    {
        $sets = [];
        $domDoc = new DOMDocument();
        $domDoc->loadXML($variantXML);
        $xpath = new DOMXPath($domDoc);

        foreach ($this->getParameter('sets') as $setKey => $setDefinition) {
            if (is_array($setDefinition)) {
                foreach ($setDefinition as $def) {
                    $query = $this->buildXPath($def, 'lido');
                    if ($this->extractSet($sets, $query, $xpath, $setKey)) break;
                }
            } else {
                $query = $this->buildXPath($setDefinition, 'lido');
                $this->extractSet($sets, $query, $xpath, $setKey);
            }
        }

        return $sets;
    }

    private function extractSet(array &$sets, string $query, DOMXPath $xpath, string $setKey): bool
    {
        $foundSet = false;
        $nodes = $xpath->query($query);
        if ($nodes->length > 0) {
            foreach ($nodes as $node) {
                $value = $node->nodeValue;
                if ($value !== 'n/a') {
                    $spec = $setKey . ':' . $this->cleanSpec($value);
                    $sets[] = $spec;
                    $foundSet = true;

                    if (!$this->setRepository->findOneByProperty('spec', $spec)) {
                        $this->dm->persist(new Set($spec, $value));
                        $this->dm->flush();
                    }
                }
            }
        }
        return $foundSet;
    }

    private function buildXPath(string $xpath, string $namespace, ?string $language = null): string
    {
        if ($language) {
            $xpath = str_replace('{language}', $language, $xpath);
        }
        $prepend = str_starts_with($xpath, '(') ? '(' : '';
        if ($prepend) {
            $xpath = substr($xpath, 1);
        }

        $replacements = [
            '/\[@(?!xml|text|contains|last)/' => '[@' . $namespace . ':${1}',
            '/\(@(?!xml|text|contains|last)/' => '(@' . $namespace . ':${1}',
            '/\[(?![@0-9]|not\(|text|contains|last)/' => '[' . $namespace . ':${1}',
            '/\/@/' => '/@' . $namespace . ':',
            '/\/([^@\/])/' => '/' . $namespace . ':${1}',
            '/ and @(?!xml)/' => ' and @' . $namespace . ':${1}',
            '/ and not\(([^@])/' => ' and not(' . $namespace . ':${1}',
        ];

        foreach ($replacements as $pattern => $replacement) {
            $xpath = preg_replace($pattern, $replacement, $xpath);
        }

        if (!str_starts_with($xpath, '/')) {
            $xpath = $namespace . ':' . $xpath;
        }

        return $prepend . 'descendant::' . $xpath;
    }

    private function cleanSpec(string $spec): string
    {
        $spec = strtolower($spec);
        $spec = preg_replace('/[^a-z0-9 _\-]/', '', $spec);
        $spec = str_replace([' ', '-'], '_', $spec);
        return preg_replace('/_+/', '_', trim($spec));
    }

    private function xmlToArrayNs(SimpleXMLElement $xml): array
    {
        $result = [];

        // Attributes (all namespaces)
        $namespaces = $xml->getDocNamespaces(true);
        $namespaces[''] = null;

        foreach ($namespaces as $prefix => $ns) {
            $attrs = $ns ? $xml->attributes($ns, true) : $xml->attributes();
            foreach ($attrs as $name => $value) {
                $key = $prefix ? "@{$prefix}:{$name}" : "@{$name}";
                $result[$key] = (string)$value;
            }
        }

        // Children (all namespaces)
        $hasChildren = false;
        foreach ($namespaces as $prefix => $ns) {
            $children = $ns ? $xml->children($ns, true) : $xml->children();
            foreach ($children as $childName => $child) {
                $hasChildren = true;
                $key = $prefix ? "{$prefix}:{$childName}" : $childName;

                $value = $this->xmlToArrayNs($child);

                if (array_key_exists($key, $result)) {
                    if (!is_array($result[$key]) || !array_is_list($result[$key])) {
                        $result[$key] = [$result[$key]];
                    }
                    $result[$key][] = $value;
                } else {
                    $result[$key] = $value;
                }
            }
        }

        $text = trim((string)$xml);
        if ($text !== '') {
            if ($hasChildren || count($xml->attributes()) > 0) {
                $result['#'] = $text;
            } else {
                return [ $text ];
            }
        }

        return $result;
    }

    private function parseXmlToArrayWithNamespaces(string $xmlString): array
    {
        $clean = preg_replace(
            '/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xED[\xA0-\xBF].|\xEF\xBF[\xBE\xBF]/',
            "\xEF\xBF\xBD",
            $xmlString
        );

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($clean, 'SimpleXMLElement', LIBXML_NOCDATA);
        if ($xml === false) {
            throw new UnprocessableEntityHttpException('Invalid XML provided.');
        }

        return $this->xmlToArrayNs($xml);
    }
}
