<?php

namespace App\DataType;

interface DataTypeInterface
{
    /**
     * Haal een map op van XML namespaces die dit dataType definiëren.
     */
    public function getNamespaceMap(): array;

    /**
     * Haal het XML root-element op.
     */
    public function getRootElement(): string;

    /**
     * Haal de catalogusmap op met lokale XSD-schema's voor het dataType.
     */
    public function getCatalog(): array;

    /**
     * Haal het XSD-schema op.
     */
    public function getSchema(): string;

    /**
     * Haal het Object ID op.
     *
     * @param mixed $record De record waarvan het object-ID wordt opgehaald.
     */
    public function getObjectId(mixed $record): array;

    /**
     * Haal het Record ID op.
     *
     * @param mixed $record De record waarvan het record-ID wordt opgehaald.
     */
    public function getRecordId(mixed $record): array;
}
