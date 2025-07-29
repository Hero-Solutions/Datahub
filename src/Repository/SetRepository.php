<?php

namespace App\Repository;

use App\Document\Record;
use App\Document\Set;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;

class SetRepository extends DocumentRepository
{
    public function __construct(DocumentManager $documentManager)
    {
        parent::__construct($documentManager, $documentManager->getUnitOfWork(), $documentManager->getClassMetadata(Set::class));
    }

    public function findOneByProperty(string $field, string $value): ?Record
    {
        return $this->createQueryBuilder()
            ->field($field)->equals($value)
            ->getQuery()
            ->getSingleResult();
    }

    public function findByCriteria(array $criteria = [], ?array $orderBy = null, ?int $limit = null, ?int $offset = null)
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

        return $builder->getQuery()->execute();
    }

    public function findByUpdatedBetween(?\DateTime $from = null, ?\DateTime $until = null, ?int $limit = null, ?int $offset = null, bool $count = false)
    {
        $builder = $this->createQueryBuilder();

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

        return $count ? $builder->count()->getQuery()->execute() : $builder->getQuery()->execute();
    }

    public function count(): int
    {
        return $this->createQueryBuilder()
            ->count()
            ->getQuery()
            ->execute();
    }
}
