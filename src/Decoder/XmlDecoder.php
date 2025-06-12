<?php

namespace App\Decoder;

use App\Builder\ConverterFactoryInterface;
use App\Converter\ConverterServiceInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Serializer\Encoder\DecoderInterface;

class XmlDecoder implements DecoderInterface
{
    private LoggerInterface $logger;
    private ConverterServiceInterface $converter;

    public function __construct(LoggerInterface $logger, ConverterFactoryInterface $converterFactory)
    {
        $this->logger = $logger;
        $converterFactory->setConverter('lidoxml');
        $this->converter = $converterFactory->getConverter();

        $this->logger->debug('Initialized XMLDecoder');
    }

    public function decode(string $data, string $format, array $context = []): mixed
    {
        try {
            // Verwijder ongeldige XML-tekens
            if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xED[\xA0-\xBF].|\xEF\xBF[\xBE\xBF]/', $data)) {
                $data = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]|\xED[\xA0-\xBF].|\xEF\xBF[\xBE\xBF]/', "\xEF\xBF\xBD", $data);
            }

            return $this->converter->read($data);
        } catch (\Exception $e) {
            $this->logger->error('Invalid XML: ' . $e->getMessage());
            throw new BadRequestHttpException('Invalid XML: ' . $e->getMessage());
        }
    }

    public function supportsDecoding(string $format): bool
    {
        return $format === 'json' || $format === 'xml' || $format === 'lidoxml';
    }
}
