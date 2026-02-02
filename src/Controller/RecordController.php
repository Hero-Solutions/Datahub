<?php

namespace App\Controller;

use App\Builder\ConverterFactory;
use App\Document\Record;
use App\Document\Set;
use App\Document\UpdatedRecord;
use App\Repository\RecordRepository;
use App\Repository\SetRepository;
use App\Repository\UpdatedRecordRepository;
use App\Representation\RecordsOffsetRepresentation;
use App\Representation\RecordsRepresentation;
use Doctrine\ODM\MongoDB\DocumentManager;
use DOMDocument;
use DOMXPath;
use Exception;
use Hateoas\HateoasBuilder;
use Hateoas\Representation\CollectionRepresentation;
use Hateoas\Representation\OffsetRepresentation;
use JMS\Serializer\SerializationContext;
use phpDocumentor\Reflection\Types\Array_;
use Psr\Log\LoggerInterface;
use SimpleXMLElement;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use FOS\RestBundle\Controller\Annotations as FOS;
use FOS\RestBundle\Request\ParamFetcherInterface;
use JMS\Serializer\SerializerInterface;

class RecordController extends AbstractController
{
    private RecordRepository $recordRepository;
    private UpdatedRecordRepository $updatedRecordRepository;
    private DocumentManager $dm;
    private SerializerInterface $serializer;
    private ConverterFactory $converterFactory;
    private SetRepository $setRepository;
    private LoggerInterface $logger;

    public function __construct(
        RecordRepository $recordRepository,
        UpdatedRecordRepository $updatedRecordRepository,
        DocumentManager $dm,
        SerializerInterface $serializer,
        ConverterFactory $converterFactory,
        SetRepository $setRepository,
        LoggerInterface $logger
    )
    {
        $this->recordRepository = $recordRepository;
        $this->updatedRecordRepository = $updatedRecordRepository;
        $this->dm = $dm;
        $this->serializer = $serializer;
        $this->converterFactory = $converterFactory;
        $this->setRepository = $setRepository;
        $this->logger = $logger;
    }

    #[FOS\Get(
        '/api/v1/data',
        name: 'get_records',
        defaults: ['_format' => 'json']
    )]
    #[FOS\Get(
        '/api/v1/data.{_format}',
        name: 'get_records_with_format',
        requirements: ['_format' => '[^.]+'],
        defaults: ['_format' => 'json']
    )]
    #[FOS\View(serializerGroups: ['list'], serializerEnableMaxDepthChecks: true)]
    public function cgetRecordsAction(Request $request): Response
    {
        $offset = max(0, (int) $request->query->get('offset', 0));
        $limit  = (int) $request->query->get('limit', 5);

        if ($limit < 1) {
            return new Response('Limit must be greater than 0.', Response::HTTP_BAD_REQUEST);
        }

        $limit = min($limit, 100);

        $records = $this->recordRepository->findBy([], null, $limit, $offset);
        foreach ($records as $record) {
            $record->convertJsonToArray();
        }

        $total = $this->recordRepository->count();

        $offsetCollection = new RecordsOffsetRepresentation(
            new RecordsRepresentation($records),
            'get_records',
            [],
            $offset,
            $limit,
            $total
        );

        $context = SerializationContext::create()->setGroups(['Default', 'json']);
        $json = $this->serializer->serialize($offsetCollection, 'json', $context);

        return new Response(
            $json,
            Response::HTTP_OK,
            ['Content-Type' => 'application/hal+json']
        );
    }

    #[FOS\Get(
        '/api/v1/data/{recordIds}.{_format}',
        requirements: [
            'recordIds' => '.+(?=\.[^.]+$)',
            '_format' => '[^.]+'
        ],
        defaults: ['_format' => 'json']
    )]
    #[FOS\Get(
        '/api/v1/data/{recordIds}',
        requirements: [
            'recordIds' => '.+'
        ],
        defaults: ['_format' => 'json']
    )]
    #[FOS\View(serializerGroups: ['single'], serializerEnableMaxDepthChecks: true)]
    public function getRecordAction(Request $request, Record $record): Response
    {
        $format = $request->getRequestFormat();

        if ($format === 'xml') {
            return new Response(
                $record->getRaw(),
                Response::HTTP_OK,
                ['Content-Type' => 'application/xml']
            );
        }

        $record->convertJsonToArray();

        $hateoas = HateoasBuilder::create()->build();
        $context = SerializationContext::create()->setGroups(['json']);
        $json = $hateoas->serialize($record, 'json', $context);

        return new Response($json, Response::HTTP_OK, ['Content-Type' => 'application/hal+json']);
    }

    #[FOS\Post('/api/v1/data')]
    #[FOS\View(statusCode: 201, serializerGroups: ['single'], serializerEnableMaxDepthChecks: true)]
    public function postRecordAction(Request $request): Response
    {
        return $this->createRecord($request);
    }

    #[FOS\Put('/api/v1/data/{id}', requirements: ['id' => '.+?'])]
    #[FOS\View(serializerGroups: ['single'], serializerEnableMaxDepthChecks: true)]
    public function putRecordAction(Request $request, string $id): Response
    {
        return $this->createRecord($request, $id);
    }

    #[FOS\Delete('/api/v1/data/{recordIds}', requirements: ['recordIds' => '.+?'])]
    #[FOS\View(statusCode: 204)]
    public function deleteRecordAction(Request $request, Record $record): Response
    {
        $this->dm->remove($record);
        $this->dm->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    public function createRecord(Request $request, $id = null): Response
    {
        $rawContent = $request->getContent();
        $recordData = $this->converterFactory->getConverter()->read($rawContent);

        if (empty($recordData)) {
            throw new UnprocessableEntityHttpException('No record was provided.');
        }

        $dataType = $this->converterFactory->getConverter()->getDataType();
        $recordIds = $dataType->getRecordId($recordData);
        $objectIds = $dataType->getObjectId($recordData);

        //TODO fetch record ID prefix and store in updated record, so that we check institution per institution
        //this way, if KMSKA server is offline, we don't delete all their records

        $variantJSON = json_encode($recordData);
        $variantXML = preg_replace(
            '/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xED[\xA0-\xBF].|\xEF\xBF[\xBE\xBF]/',
            "\xEF\xBF\xBD",
            $request->getContent()
        );

        if($id !== null) {
            $record = $this->recordRepository->findOneByProperty('recordIds', $id);
            $updatedRecord = $this->updatedRecordRepository->findOneByProperty('recordIds', $id);
        } else {
            $record = null;
            $updatedRecord = null;
        }

        if ($record instanceof Record) {
            if ($record->getRecordIds() !== $recordIds) {
                $record->setRecordIds($recordIds);
            }
            if ($record->getObjectIds() !== $objectIds) {
                $record->setObjectIds($objectIds);
            }
            if ($record->getSets() !== $this->extractSetsFromRecord($variantXML)) {
                $record->setSets($this->extractSetsFromRecord($variantXML));
            }
            if ($record->getRaw() !== $variantXML) {
                $record->setRaw($variantXML);
            }
            if ($record->getJson() !== $variantJSON) {
                $record->setJson($variantJSON);
            }
        } else {
            $record = new Record();
            $record->setRecordIds($recordIds);
            $record->setObjectIds($objectIds);
            $record->setSets($this->extractSetsFromRecord($variantXML));
            $record->setRaw($variantXML);
            $record->setJson($variantJSON);
            $this->dm->persist($record);
        }

        $this->dm->flush();

        $id = $record->getId();

        if (!$id) {
            throw new BadRequestHttpException('Could not store updated record.');
        } else {
            $response = Response::HTTP_NO_CONTENT;
            $headers = [];
        }

        if($updatedRecord instanceof UpdatedRecord) {
            $updatedRecord->setUpdated();
            if($updatedRecord->getObjectIds() !== $objectIds) {
                $updatedRecord->setObjectIds($objectIds);
            }
        } else {
            $prefix = "";
            foreach($recordIds as $recordId) {
                $pos = strrpos($recordId, ":");
                if ($pos !== false) {
                    $prefix = substr($recordId, 0, $pos);
                    break;
                } else {
                    $prefix = $recordId;
                }
            }
            $updatedRecord = new UpdatedRecord($prefix);
            $updatedRecord->setRecordIds($recordIds);
            $updatedRecord->setObjectIds($objectIds);
        }

        $this->dm->persist($updatedRecord);
        $this->dm->flush();

        return new Response('', $response, $headers);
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
}
