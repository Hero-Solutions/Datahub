<?php

namespace App\Command;

use App\Repository\RecordRepository;
use App\Repository\UpdatedRecordRepository;
use DateTime;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand(name: 'app:test-delete-outdated-records')]
class TestDeleteOutdatedRecordsCommand
{
    private RecordRepository $recordRepository;
    private UpdatedRecordRepository $updatedRecordRepository;
    private LoggerInterface $logger;

    public function __construct(RecordRepository $recordRepository, UpdatedRecordRepository $updatedRecordRepository, LoggerInterface $logger)
    {
        $this->recordRepository = $recordRepository;
        $this->updatedRecordRepository = $updatedRecordRepository;
        $this->logger = $logger;
    }

    public function __invoke(): int
    {
        $cmd = new DeleteOutdatedRecordsCommand($this->recordRepository, $this->updatedRecordRepository, $this->logger);
        return $cmd->deleteOutdatedRecords(true);
    }
}
