<?php

namespace App\Representation;

use Hateoas\Configuration\Annotation as Hateoas;
use Hateoas\Representation\CollectionRepresentation;
use JMS\Serializer\Annotation as Serializer;

#[Serializer\ExclusionPolicy('all')]
#[Serializer\XmlRoot('collection')]
#[Hateoas\Relation(
    name: 'records',
    embedded: new Hateoas\Embedded(
        content: 'expr(object.getResources())'
    )
)]
class RecordsRepresentation
{
    private array $resources;

    public function __construct(iterable $resources)
    {
        $this->resources = is_array($resources) ? $resources : iterator_to_array($resources);
    }

    public function getResources(): array
    {
        return $this->resources;
    }
}
