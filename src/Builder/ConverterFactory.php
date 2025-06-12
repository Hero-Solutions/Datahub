<?php

namespace App\Builder;

use App\Converter\ConverterServiceInterface;
use App\Converter\XMLConverterService;
use App\DataType\DataTypeInterface;
use App\DataType\DataTypeRegisterInterface;
use RuntimeException;

final class ConverterFactory implements ConverterFactoryInterface
{
    private ?ConverterServiceInterface $converter = null;

    public function __construct(
        private readonly DataTypeRegisterInterface $dataTypeRegister
    ) {}

    public function setConverter(string $dataType): void
    {
        $converterClass = $this->dataTypeRegister->getDataType($dataType);

        if (!$converterClass || !class_exists($converterClass)) {
            throw new RuntimeException(sprintf(
                'Could not instantiate a converter: format "%s" is not registered.',
                $dataType
            ));
        }

        $instance = new $converterClass();

        if (!$instance instanceof DataTypeInterface) {
            throw new RuntimeException(sprintf(
                'Converter class "%s" must implement DataTypeInterface.',
                $converterClass
            ));
        }

        $this->converter = new XMLConverterService($instance);
    }

    public function getConverter(): ConverterServiceInterface
    {
        if (!$this->converter) {
            throw new RuntimeException('No converter has been set. Call setConverter() first.');
        }

        return $this->converter;
    }
}
