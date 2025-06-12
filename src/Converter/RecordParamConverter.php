<?php

namespace App\Converter;

use App\Document\Record;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RecordParamConverter implements ValueResolverInterface
{
    private DocumentManager $dm;
    public function __construct(DocumentManager $dm)
    {
        $this->dm = $dm;
    }

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if ($argument->getType() !== Record::class) {
            return [];
        }

        $recordIds = $request->attributes->get('recordIds');

        if (!$recordIds) {
            throw new NotFoundHttpException('No recordIds provided in request.');
        }

        $record = $this->dm
            ->getRepository(Record::class)
            ->findOneBy(['recordIds' => $recordIds]);

        if (!$record instanceof Record) {
            throw new NotFoundHttpException('Record not found.');
        }

        return [$record];
    }
}
