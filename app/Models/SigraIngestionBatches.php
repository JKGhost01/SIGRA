<?php
declare(strict_types=1);
namespace App\Models;

require_once APPPATH.'Helpers/azyron_record_helper.php';

final class SigraIngestionBatches implements \App\Modules\SeismicIngestion\Application\Contracts\IngestionAuditRepository
{
    use \App\Helpers\EntityRecord;
    private string $table = 'sigra_ingestion_batches';
    private array $allowedFields = ['batch_id', 'started_at_utc', 'finished_at_utc', 'duration_ms', 'saved_count', 'summary', 'created_at', 'updated_at'];

    public function record(array $batch): void
    {
        $this->storeRow($batch);
    }
}
