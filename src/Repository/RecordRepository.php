<?php

namespace App\Repository;

use App\Document\Record;
use App\Document\Set;
use DateTime;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\MongoDBException;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

class RecordRepository extends DocumentRepository
{
    public function __construct(DocumentManager $documentManager)
    {
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(Record::class));
    }

    public function findOneByProperty(string $field, string $value): ?Record
    {
        return $this->createQueryBuilder()
            ->field($field)->equals($value)
            ->getQuery()
            ->getSingleResult();
    }

    public function findByCriteria(array $criteria = [], ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        $builder = $this->createQueryBuilder();

        foreach ($criteria as $field => $value) {
            $builder->field($field)->equals($value);
        }

        if ($orderBy) {
            foreach ($orderBy as $field => $direction) {
                $builder->sort($field, $direction);
            }
        }

        if ($limit !== null) {
            $builder->limit($limit);
        }

        if ($offset !== null) {
            $builder->skip($offset);
        }

        return $builder->getQuery()->execute()->toArray();
    }

    public function findByUpdatedBetween(
        ?DateTime $from = null,
        ?DateTime $until = null,
        ?int $limit = null,
        ?int $offset = null,
        bool $count = false,
        ?string $set = null,
    ): array|int {
        $builder = $this->createQueryBuilder();

        if ($set !== null) {
            $builder->field('sets')->equals($set);
        }

        if ($from !== null) {
            $builder->field('updated')->gte($from);
        }

        if ($until !== null) {
            $builder->field('updated')->lte($until);
        }

        if ($limit !== null) {
            $builder->limit($limit);
        }

        if ($offset !== null) {
            $builder->skip($offset);
        }

        return $count ? $builder->count()->getQuery()->execute() : $builder->getQuery()->execute()->toArray();
    }

    /**
     * Find records between $from and $until times.
     *
     * This function will return a set of records based on the 'updated' property.
     * This means the returned set contains recors which were updated between $from
     * and until.
     *
     * @param mixed|null $from The date from (timestamp, DateTime or MongoDate)
     * @param mixed|null $until The date until (timestamp, DateTime or MongoDate)
     * @param int|null $limit
     * @param int|null $offset
     * @param bool $count
     * @return array of nodes
     * @throws MongoDBException
     */
    public function findByBetweenFromUntil(mixed $from = null, mixed $until = null,
                                           ?int   $limit = null, ?int $offset = null,
                                           bool  $count = false): array|int
    {
        $builder = $this->createQueryBuilder('Record');

        if (!is_null($from) && is_null($until)) {
            $builder->field('updated')->gte($from);
        }

        if (is_null($from) && !is_null($until)) {
            $builder->field('updated')->lte($until);
        }

        if (!is_null($from) && !is_null($until)) {
            $builder
                ->field('updated')->gte($from)
                ->field('updated')->lte($until);
        }

        if (!is_null($limit)) {
            $builder = $builder->limit($limit);
        }

        if (!is_null($offset)) {
            $builder = $builder->skip($offset);
        }

        if ($count) {
            $builder = $builder->count();
            return $builder->getQuery()->execute();
        } else {
            return $builder->getQuery()->execute()->toArray();
        }
    }

    public function count(): int
    {
        return $this->createQueryBuilder()
            ->count()
            ->getQuery()
            ->execute();
    }
}
