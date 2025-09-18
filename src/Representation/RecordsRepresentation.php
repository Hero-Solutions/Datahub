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
class RecordsRepresentation extends CollectionRepresentation
{
}
