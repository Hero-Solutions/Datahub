<?php

namespace App\Repository;

use App\Document\Record as DocRecord;
use App\Repository\RecordRepository as DOCRecordRepository;
use App\Repository\SetRepository;
use DateMalformedStringException;
use DateTime;
use Doctrine\ODM\MongoDB\MongoDBException;
use DOMDocument;
use Picturae\OaiPmh\Exception\IdDoesNotExistException;
use Picturae\OaiPmh\Exception\BadResumptionTokenException;
use Picturae\OaiPmh\Implementation\MetadataFormatType as ImplementationMetadataFormatType;
use Picturae\OaiPmh\Implementation\Record;
use Picturae\OaiPmh\Implementation\RecordList as OaiRecordList;
use Picturae\OaiPmh\Implementation\Repository\Identity as ImplementationIdentity;
use Picturae\OaiPmh\Implementation\Set;
use Picturae\OaiPmh\Implementation\SetList;
use Picturae\OaiPmh\Implementation\Record\Header;
use Picturae\OaiPmh\Interfaces\MetadataFormatType;
use Picturae\OaiPmh\Interfaces\RecordList;
use Picturae\OaiPmh\Interfaces\Repository as InterfaceRepository;
use Picturae\OaiPmh\Interfaces\Repository\Identity;
use Picturae\OaiPmh\Interfaces\SetList as InterfaceSetList;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Implements the various verbs the OAI endpoint stream_supports.
 */
class Repository implements InterfaceRepository
{
    private string $oaiBaseUrl = '';
    private string $repositoryName = '';
    private array $contactEmail = [];
    private int $paginationSize = 25;
    private DOCRecordRepository $recordRepository;
    private SetRepository $setRepository;

    public function __construct(DOCRecordRepository $recordRepository, SetRepository $setRepository)
    {
        $this->recordRepository = $recordRepository;
        $this->setRepository = $setRepository;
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

    /**
     * Implements verb ListSets.
     *
     * @return InterfaceSetList
     */
    public function listSets(): InterfaceSetList
    {
        $allSets = $this->setRepository->findAll();
        $items = [];
        foreach ($allSets as $set) {
            $items[] = new Set($set->getSpec(), $set->getName());
        }
        return new SetList($items);
    }

    /**
     * Implements verb ListSetsByToken.
     *
     * @param string $token
     * @return InterfaceSetList
     */
    public function listSetsByToken($token): InterfaceSetList
    {
        $params = $this->decodeResumptionToken($token);
        return $this->listSets();
    }

    /**
     * Implements verb getRecord.
     *
     * @param string $metadataFormat
     * @param string $identifier
     *
     * @return Record
     */
    public function getRecord($metadataFormat, $identifier): Record
    {
        $record = $this->recordRepository->findOneByProperty('recordIds', $identifier);

        if (!$record instanceof DocRecord) {
            throw new IdDoesNotExistException('No matching identifier ' . $identifier);
        }

        $updated = $record->getUpdated();
        $xml = $record->getRaw();
        $sets = $record->getSets();
        $metadata = new DOMDocument();
        $metadata->loadXML($xml);

        $header = new Header($identifier, $updated, $sets);
        return new Record($header, $metadata);
    }

    /**
     * Implements verb ListRecords.
     *
     * @param ?string $metadataFormat metadata format of the records to be fetched or null if only headers are fetched
     * @param ?DateTime|null $from
     * @param ?DateTime|null $until
     * @param ?string $set name of the set containing this record
     *
     * @return RecordList|OaiRecordList
     */
    public function listRecords(?string $metadataFormat = null,
                                ?DateTime $from = null,
                                ?DateTime $until = null,
                                ?string $set = null): RecordList|OaiRecordList
    {
        return $this->listRecordsWithOffset($metadataFormat, $from, $until, $set);
    }

    public function listRecordsWithOffset(?string $metadataFormat = null,
                                          ?DateTime $from = null,
                                          ?DateTime $until = null,
                                          ?string $set = null,
                                          $offset = 0): RecordList|OaiRecordList
    {
        $limit = $this->getPaginationSize();

        if (is_null($from) && is_null($until)) {
            if (is_null($set)) {
                $records = $this->recordRepository->findBy([], null, $limit, $offset);
                $totalCount = $this->recordRepository->count([]);
            } else {
                $records = $this->recordRepository->findBy(['sets' => $set], null, $limit, $offset);
                $totalCount = $this->recordRepository->count(['sets' => $set]);
            }
            $intervalCount = count($records);
        } else {
            try {
                $records = $this->recordRepository->findByBetweenFromUntil($from, $until, $limit, $offset);
                $totalCount = $this->recordRepository->findByBetweenFromUntil($from, $until);
            } catch (MongoDBException $e) {
                echo $e . PHP_EOL;
                $records = [];
                $totalCount = 0;
            }
            $intervalCount = count($records);
        }

        $token = null;
        if ($intervalCount < $totalCount) {
            $nextOffset = $offset + $limit;
            $token = $this->encodeResumptionToken($nextOffset, $from, $until, $metadataFormat, $set);
        }

        $items = [];
        foreach ($records as $record) {
            if (!$record instanceof DOCRecord) {
                continue;
            }

            $identifiers = $record->getRecordIds();
            $updated = $record->getUpdated();
            $xml = $record->getRaw();
            $sets = $record->getSets();
            $metadata = new DOMDocument();
            $metadata->loadXML($xml);

            $identifier = array_pop($identifiers);
            $header = new Header($identifier, $updated, $sets);
            $items[] = new Record($header, $metadata);
        }

        return new OaiRecordList($items, $token, $totalCount);
    }

    /**
     * Implements verb ListRecordsByToken.
     *
     * @param string $token
     *
     * @return RecordList
     */
    public function listRecordsByToken($token): RecordList
    {
        $params = $this->decodeResumptionToken($token);
        extract($params);

        $records = $this->listRecordsWithOffset($metadataPrefix, $from, $until, $set, $offset);

        $totalCount = $records->getCompleteListSize();
        $limit = $this->getPaginationSize();
        $nextOffset = $offset + $limit;

        $token = null;
        if ($nextOffset < $totalCount) {
            $token = $this->encodeResumptionToken($nextOffset, $from, $until, $metadataPrefix, $set);
        }

        return new OaiRecordList($records->getItems(), $token, $totalCount);
    }

    /**
     * Implements verb ListMetadataFormats.
     *
     * @param ?string $identifier
     *
     * @return MetadataFormatType[]
     */
    public function listMetadataFormats(?string $identifier = null): array
    {
        $formats = [];
        $formats[] = new ImplementationMetadataFormatType(
            'oai_dc',
            'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
            'http://www.openarchives.org/OAI/2.0/oai_dc/'
        );

        $formats[] = new ImplementationMetadataFormatType(
            'oai_rdf',
            'http://www.openarchives.org/OAI/2.0/rdf.xsd',
            'http://www.w3.org/2004/02/skos/core#'
        );

        $formats[] = new ImplementationMetadataFormatType(
            'oai_lido',
            'http://www.lido-schema.org/schema/v1.1/lido-v1.1-public-beta.xsd',
            'http://www.lido-schema.org/'
        );

        return $formats;
    }


    /**
     * Decodes resumption token.
     *
     * Possible properties are:
     *
     * ->offset
     * ->metadataPrefix
     * ->set
     * ->from (timestamp)
     * ->until (timestamp)
     *
     * @param string $token
     *
     * @return array containing resumption token parameters
     */
    private function decodeResumptionToken($token): array
    {
        $decoded = json_decode(base64_decode($token));

        if (is_null($decoded)) {
            throw new BadResumptionTokenException('An invalid resumptionToken was given');
        }

        $params = (array) $decoded;

        if (!empty($params['from'])) {
            try {
                $params['from'] = new DateTime('@' . $params['from']);
            } catch (DateMalformedStringException $e) {
                $params['from'] = null;
            }
        }

        if (!empty($params['until'])) {
            try {
                $params['until'] = new DateTime('@' . $params['until']);
            } catch (DateMalformedStringException $e) {
                $params['until'] = null;
            }
        }

        return $params;
    }

    /**
     * Encodes a resumption token.
     *
     * @param int $offset
     * @param ?DateTime|null $from
     * @param ?DateTime|null $until
     * @param ?string $metadataPrefix
     * @param ?string $set
     *
     * @return string
     */
    private function encodeResumptionToken(
        int $offset = 0,
        ?DateTime $from = null,
        ?DateTime $until = null,
        ?string $metadataPrefix = null,
        ?string $set = null
    ): string
    {
        $params = [];
        $params['offset'] = $offset;
        $params['metadataPrefix'] = $metadataPrefix;
        $params['set'] = $set;
        $params['from'] = null;
        $params['until'] = null;

        if ($from) {
            $params['from'] = $from->getTimestamp();
        }

        if ($until) {
            $params['until'] = $until->getTimestamp();
        }

        return base64_encode(json_encode($params));
    }

    /**
     * Returns OAI endpoint base URL.
     * @return string the base URL of the OAI repository
     */
    public function getBaseUrl(): string
    {
        return $this->oaiBaseUrl;
    }

    /**
     * Sets OAI endpoint base URL.
     * @param RequestStack $requestStack
     */
    public function setBaseUrl(RequestStack $requestStack): void
    {
        $request = $requestStack->getCurrentRequest();
        $this->oaiBaseUrl = $request->getSchemeAndHttpHost();
    }

    /**
     * Returns OAI repository name.
     * @return string the base URL of the OAI repository
     */
    public function getRepositoryName(): string
    {
        return $this->repositoryName;
    }

    /**
     * Sets OAI repository name.
     * @param string $repoName the name of the OAI repository
     */
    public function setRepositoryName(string $repoName): void
    {
        $this->repositoryName = $repoName;
    }

    /**
     * Returns OAI endpoint base URL.
     * @return array the contact e-mail addresses
     */
    public function getContactEmail(): array
    {
        return $this->contactEmail;
    }

    /**
     * Sets OAI endpoint base URL.
     * @param string $email string with single email address or string of email addresses separated by commas
     */
    public function setContactEmail($email): void
    {
        $this->contactEmail = explode(',', $email);
    }

    /**
     * Returns number of records for pages in OAI endpoint.
     *
     * @return int
     */
    public function getPaginationSize(): int
    {
        return $this->paginationSize;
    }

    /**
     * Sets number of records for pages in OAI endpoint.
     * @param int $pageSize size of pages
     */
    public function setPaginationSize(int $pageSize): void
    {
        $this->paginationSize = $pageSize;
    }

    /**
     * Get whether deleted records are kept.
     *
     * @return string yes or no
     */
    public function getKeepDeletedRecords(): string
    {
        return 'no';
    }

    /**
     * Get earliest modified timestamp.
     *
     * @return DateTime DateTime object
     */
    public function getEarliestDateStamp(): DateTime
    {
        return new DateTime();
    }

    /**
     * Returns datetime granularity for the OAI repository
     * @return string datetime granularity for the OAI repository
     */
    public function getGranularity(): string
    {
        return "YYYY-MM-DDThh:mm:ssZ";
    }

}
