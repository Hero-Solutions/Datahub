<?php
declare(strict_types=1);

use App\Document\Record;
use App\Repository\OAIRepository;
use App\Repository\RecordRepository;
use App\Repository\SetRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

// Two one-record pages, without a Symfony kernel or a MongoDB connection.
$records = new class extends RecordRepository {
    public array $queries = [];

    public function __construct() {}

    public function findByUpdatedBetween(
        ?DateTime $from = null,
        ?DateTime $until = null,
        ?int $limit = null,
        ?int $offset = null,
        bool $count = false,
        ?string $set = null,
    ): array|int {
        $this->queries[] = [$set, $from?->getTimestamp(), $until?->getTimestamp(), $limit, $offset, $count];
        if ($count) {
            return 2;
        }

        $record = new Record();
        $record->prePersist();
        $record->setRecordIds(["test:$offset"]);
        $record->setRaw('<sample/>');
        return [$record];
    }
};
$sets = new class extends SetRepository {
    public function __construct() {}
};

foreach ([
    // Default, requested set, effective filter on both pages.
    [null, null, null],
    [null, 'all', 'all'],
    ['', null, null],
    ['institution:example', null, 'institution:example'],
    ['institution:example', 'classification:app', 'classification:app'],
    ['institution:example', 'all', null],
] as [$default, $requested, $effective]) {
    $oai = new OAIRepository($records, $sets, 'Test', 'test@example.invalid', 1, $default);
    foreach ([[null, null], [new DateTime('@0'), new DateTime('@123')]] as [$from, $until]) {
        $records->queries = [];
        $first = $oai->listRecords('oai_lido', $from, $until, $requested);
        $last = $oai->listRecordsByToken($first->getResumptionToken());
        $filter = [$effective, $from?->getTimestamp(), $until?->getTimestamp()];
        if ($last->getResumptionToken() !== null || $records->queries !== [
            [...$filter, 1, 0, false], [...$filter, null, null, true],
            [...$filter, 1, 1, false], [...$filter, null, null, true],
        ]) {
            throw new RuntimeException("Unexpected OAI pagination for default '$default' and set '$requested'.");
        }
    }
}

echo "OAI default set, explicit sets and pagination passed.\n";
