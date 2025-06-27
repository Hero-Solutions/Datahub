<?php

namespace App\Repository;

use App\Document\Record as DOCRecord;
use DateTime;
use DOMDocument;
use Picturae\OaiPmh\Exception\BadResumptionTokenException;
use Picturae\OaiPmh\Exception\IdDoesNotExistException;
use Picturae\OaiPmh\Implementation\MetadataFormatType as ImplementationMetadataFormatType;
use Picturae\OaiPmh\Implementation\Record;
use Picturae\OaiPmh\Implementation\RecordList as OaiRecordList;
use Picturae\OaiPmh\Implementation\Repository\Identity as ImplementationIdentity;
use Picturae\OaiPmh\Implementation\Set;
use Picturae\OaiPmh\Implementation\SetList;
use Picturae\OaiPmh\Implementation\Record\Header;
use Picturae\OaiPmh\Interfaces\RecordList;
use Picturae\OaiPmh\Interfaces\Repository as InterfaceRepository;
use Picturae\OaiPmh\Interfaces\Repository\Identity;
use Picturae\OaiPmh\Interfaces\SetList as InterfaceSetList;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\Attribute\Required;

class OAIRepository implements InterfaceRepository
{
    private string $oaiBaseUrl = '';
    private string $repositoryName = '';
    /** @var string[] */
    private array $contactEmail = [];
    private int $paginationSize = 100;
    private RecordRepository $recordRepository;
    private SetRepository $setRepository;

    public function __construct(RecordRepository $recordRepository,
        SetRepository $setRepository,
        string $repositoryName,
        string $emails,
        int $paginationSize = 100,
    ) {
        $this->recordRepository = $recordRepository;
        $this->setRepository = $setRepository;
        $this->repositoryName = $repositoryName;
        $this->contactEmail = array_map('trim', explode(',', $emails));
        $this->paginationSize = $paginationSize;
    }

    public function identify(): Identity
    {
        return new ImplementationIdentity(
            $this->getRepositoryName(),
            $this->getEarliestDateStamp(),
            $this->getKeepDeletedRecords(),
            $this->getContactEmail(),
            $this->getGranularity()
        );
    }

    public function listSets(): InterfaceSetList
    {
        $items = array_map(
            fn($set) => new Set($set->getSpec(), $set->getName()),
            $this->setRepository->findAll()
        );

        return new SetList($items);
    }

    public function listSetsByToken($token): InterfaceSetList
    {
        $this->decodeResumptionToken($token);
        return $this->listSets();
    }

    public function getRecord(string $metadataFormat, string $identifier): Record
    {
        $record = $this->recordRepository->findOneByProperty('recordIds', $identifier);

        if (!$record instanceof DOCRecord) {
            throw new IdDoesNotExistException("No matching identifier: $identifier");
        }

        $updated = $record->getUpdated();
        $xml = $record->getRaw();
        $sets = $record->getSets();
        $metadata = new DOMDocument();
        $metadata->loadXML($xml);

        $header = new Header($identifier, $updated, $sets);
        return new Record($header, $metadata);
    }

    public function listRecords(
        ?string $metadataFormat = null,
        ?DateTime $from = null,
        ?DateTime $until = null,
        ?string $set = null
    ): RecordList
    {
        return $this->listRecordsWithOffset($metadataFormat, $from, $until, $set);
    }

    public function listRecordsWithOffset(
        $metadataFormat = null,
        ?DateTime $from = null,
        ?DateTime $until = null,
        $set = null,
        $offset = 0
    ): RecordList
    {
        $limit = $this->paginationSize;

        if (is_null($from) && is_null($until)) {
            if (is_null($set)) {
                $records = $this->recordRepository->findBy([], null, $limit, $offset);
                $totalCount = $this->recordRepository->count();
            } else {
                $records = $this->recordRepository->findBy(['sets' => $set], null, $limit, $offset);
                $totalCount = count($this->recordRepository->findBy(['sets' => $set]));
            }
        } else {
            $records = $this->recordRepository->findByBetweenFromUntil($from, $until, $limit, $offset);
            $totalCount = $this->recordRepository->findByBetweenFromUntil($from, $until, null, null, true);
        }

        $token = null;
        if (($offset + count($records)) < $totalCount) {
            $token = $this->encodeResumptionToken($offset + $limit, $from, $until, $metadataFormat, $set);
        }

        $items = [];
        foreach ($records as $record) {
            $identifiers = $record->getRecordIds();
            $identifier = array_pop($identifiers);
            $updated = $record->getUpdated();
            $sets = $record->getSets();

            $metadata = new DOMDocument();
            $metadata->loadXML($record->getRaw());

            $header = new Header($identifier, $updated, $sets);
            $items[] = new Record($header, $metadata);
        }

        return new OaiRecordList($items, $token, $totalCount);
    }

    public function listRecordsByToken($token): RecordList
    {
        $params = $this->decodeResumptionToken($token);
        return $this->listRecordsWithOffset(
            $params['metadataPrefix'] ?? null,
            $params['from'] ?? null,
            $params['until'] ?? null,
            $params['set'] ?? null,
            $params['offset'] ?? 0
        );
    }

    public function listMetadataFormats($identifier = null): array
    {
        return [
            new ImplementationMetadataFormatType('oai_dc', 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd', 'http://www.openarchives.org/OAI/2.0/oai_dc/'),
            new ImplementationMetadataFormatType('oai_rdf', 'http://www.openarchives.org/OAI/2.0/rdf.xsd', 'http://www.w3.org/2004/02/skos/core#'),
            new ImplementationMetadataFormatType('oai_lido', 'http://www.lido-schema.org/schema/v1.1/lido-v1.1-public-beta.xsd', 'http://www.lido-schema.org/'),
        ];
    }

    private function decodeResumptionToken(string $token): array
    {
        $decoded = json_decode(base64_decode($token), true);

        if (!is_array($decoded)) {
            throw new BadResumptionTokenException('Invalid resumptionToken');
        }

        if (!empty($decoded['from'])) {
            $decoded['from'] = new DateTime('@' . $decoded['from']);
        }

        if (!empty($decoded['until'])) {
            $decoded['until'] = new DateTime('@' . $decoded['until']);
        }

        return $decoded;
    }

    private function encodeResumptionToken(
        int $offset = 0,
        ?DateTime $from = null,
        ?DateTime $until = null,
        ?string $metadataPrefix = null,
        ?string $set = null
    ): string {
        return base64_encode(json_encode([
            'offset' => $offset,
            'metadataPrefix' => $metadataPrefix,
            'set' => $set,
            'from' => $from?->getTimestamp(),
            'until' => $until?->getTimestamp()
        ]));
    }

    public function getBaseUrl(): string
    {
        return $this->oaiBaseUrl;
    }

    #[Required]
    public function setBaseUrl(RequestStack $requestStack): void
    {
        error_log('setBaseUrl called');
        $request = $requestStack->getCurrentRequest();
        $this->oaiBaseUrl = $request ? $request->getSchemeAndHttpHost() : '';
    }

    public function getRepositoryName(): string
    {
        return $this->repositoryName;
    }

    public function setRepositoryName(string $repositoryName): void
    {
        $this->repositoryName = $repositoryName;
    }

    public function getContactEmail(): array
    {
        return $this->contactEmail;
    }

    public function setContactEmail(string $emails): void
    {
        $this->contactEmail = array_map('trim', explode(',', $emails));
    }

    public function getPaginationSize(): int
    {
        return $this->paginationSize;
    }

    public function setPaginationSize(int $size): void
    {
        $this->paginationSize = $size;
    }

    public function getKeepDeletedRecords(): string
    {
        return 'no';
    }

    public function getEarliestDateStamp(): DateTime
    {
        return new DateTime(); // of earliest record timestamp
    }

    public function getGranularity(): string
    {
        return "YYYY-MM-DDThh:mm:ssZ";
    }
}
