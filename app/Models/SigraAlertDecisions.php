<?php
declare(strict_types=1);
namespace App\Models;

require_once APPPATH.'Helpers/azyron_record_helper.php';

final class SigraAlertDecisions implements \App\Modules\Alerting\Application\Contracts\AlertDecisionLog
{
    use \App\Helpers\EntityRecord;
    private string $table = 'sigra_alert_decisions';
    private array $allowedFields = ['legacy_id', 'candidate_id', 'state', 'algorithm_version', 'reason', 'evidence', 'recorded_at_utc', 'created_at', 'updated_at'];

    public function record(array $decision): void
    {
        $this->storeNumbered($decision);
    }
}
