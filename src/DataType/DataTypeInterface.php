<?php

namespace App\DataType;

interface DataTypeInterface
{
    public function getNamespaceMap(): array;

    public function getRootElement(): string;

    public function getCatalog(): array;

    public function getSchema(): string;

    public function getObjectId(mixed $record): array;

    public function getRecordId(mixed $record): array;
}
