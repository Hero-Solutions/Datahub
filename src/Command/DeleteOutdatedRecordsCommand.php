<?php

namespace App\Command;

use App\Repository\RecordRepository;
use App\Repository\UpdatedRecordRepository;
use DateTime;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand(name: 'app:delete-outdated-records')]
class DeleteOutdatedRecordsCommand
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
        return $this->deleteOutdatedRecords(false);
    }

    public function deleteOutdatedRecords(bool $dryRun): int
    {
        $allRecords = $this->recordRepository->findAll();
        $updatedRecords = $this->updatedRecordRepository->findAll();
        if (empty($updatedRecords)) {
            $this->logAndOutput(LogLevel::ERROR, 'Error: no updated records.');
            return Command::FAILURE;
        }

        $recordsByPrefix = [];
        foreach ($updatedRecords as $record) {
            if(!array_key_exists($record->getPrefix(), $recordsByPrefix)) {
                $recordsByPrefix[$record->getPrefix()] = [];
            }
            $recordsByPrefix[$record->getPrefix()][] = $record;
        }

        $removed = 0;
        //Loop through each prefix, because each institution may have different update times
        foreach($recordsByPrefix as $prefix => $records) {

            $mostRecentDate = null;
            foreach($records as $record) {
                if($mostRecentDate === null || $record->getUpdated() > $mostRecentDate) {
                    $mostRecentDate = $record->getUpdated();
                }
            }

            if($mostRecentDate === null) {
                $this->logAndOutput(LogLevel::INFO, 'No records found for ' . $prefix . '. Aborting.');
                break;
            }

            $this->logAndOutput(LogLevel::INFO, 'Most recent record: ' . $mostRecentDate->format('Y-m-d H:i:s'));

            //Only purge old records if the most recent record is at least 1 hour old
            if($mostRecentDate > new DateTime('-1 hour')) {
                $this->logAndOutput(LogLevel::INFO, 'Currently not removing any records, latest update is less than 1 hour ago.');
                return Command::SUCCESS;
            } else {

                //Delete records that have not been updated for 2 days (adjust if needed)
                $twoDaysBeforeMostRecent = new DateTime('@' . $mostRecentDate->getTimestamp());
                $twoDaysBeforeMostRecent->modify('-2 day');

                $updatedByRecordIds = [];
                foreach ($records as $updatedRecord) {
                    $key = implode(',', $updatedRecord->getRecordIds());
                    $updatedByRecordIds[$key] = $updatedRecord;
                }

                foreach ($allRecords as $record) {
                    $key = implode(',', $record->getRecordIds());
                    if (!isset($updatedByRecordIds[$key]) || $updatedByRecordIds[$key]->getUpdated() < $twoDaysBeforeMostRecent) {

                        if(!$dryRun) {
                            $this->recordRepository->getDocumentManager()->remove($record);
                            $removed++;
                            if ($removed === 100) {
                                $this->recordRepository->getDocumentManager()->flush();
                                $removed = 0;
                            }
                            $this->logAndOutput(LogLevel::INFO, 'Removed record ' . json_encode($record->getRecordIds()) . ', ' . json_encode($record->getObjectIds())) . ', ' . $record->getTimestamp()->format('Y-m-d H:i:s');
                        } else {
                            $this->logAndOutput(LogLevel::INFO, '(Dry run) removing record ' . json_encode($record->getRecordIds()) . ', ' . json_encode($record->getObjectIds()) . ', ' . $record->getTimestamp()->format('Y-m-d H:i:s'));
                        }
                    }
                }
            }
        }
        if($removed > 0) {
            $this->recordRepository->getDocumentManager()->flush();
        }

        return Command::SUCCESS;
    }

    private function logAndOutput(string $level, string $message): void
    {
        $this->logger->log($level, $message);
        echo $message . PHP_EOL;
    }
}