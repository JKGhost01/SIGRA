<?php
declare(strict_types=1);
namespace App\Models;
use RuntimeException;
use Throwable;

require_once APPPATH.'Helpers/azyron_record_helper.php';

final class CitizenReports implements \App\Modules\CitizenReports\Application\Contracts\CitizenReportRepository
{
    use \App\Helpers\EntityRecord;
    private string $table = 'citizen_reports';
    private array $allowedFields = ['legacy_id', 'reported_at', 'latitude', 'longitude', 'felt_intensity', 'place', 'reporter_key', 'network_key', 'seismic_event_id', 'status', 'created_at', 'consent_version', 'consent_at', 'updated_at'];

    public function transaction(callable $action): mixed
    {
        $lock = 'sigra-reports:' . substr(hash('sha256', $this->db->database), 0, 40);
        $row = $this->db->query('SELECT GET_LOCK(?, 3) AS acquired', [$lock])->getRowArray();
        if ((int) ($row['acquired'] ?? 0) !== 1) throw new RuntimeException('Report processing is busy.');
        $this->db->transBegin();
        try {
            $result = $action();
            if (!$this->db->transStatus()) throw new RuntimeException('Citizen report transaction failed.');
            if (!$this->db->transCommit()) throw new \RuntimeException('Commit failed');
            return $result;
        } catch (Throwable $error) {
            $this->db->transRollback();
            throw $error;
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    public function canSubmit(string $reporter, string $network, int $now, int $hourly, int $daily): bool
    {
        foreach ([60 => 1, 3600 => $hourly, 86400 => $daily] as $seconds => $limit) {
            $count = $this->db->table('citizen_reports')->groupStart()
                ->where('reporter_key', $reporter)->orWhere('network_key', $network)->groupEnd()
                ->where('created_at >=', date('Y-m-d H:i:s', $now - $seconds))->countAllResults();
            if ($count >= $limit) return false;
        }
        return true;
    }

    public function insert(array $report): int
    {
        return $this->storeNumbered($this->translate($report));
    }

    private function translate(array $row): array
    {
        if (array_key_exists('event_id',$row)) {
            $row['seismic_event_id']=$row['event_id']===null?null:$this->reference('seismic_events',$row['event_id']);
            unset($row['event_id']);
        }
        return $row;
    }
    public function recentReports(string $since): array
    {
        return $this->builder()->select('citizen_reports.*, legacy_id AS id, seismic_events.external_id AS event_id')
            ->join('seismic_events','seismic_events.id=citizen_reports.seismic_event_id','left')
            ->where('reported_at >=',$since)->where('citizen_reports.status !=','expired')
            ->orderBy('legacy_id','ASC')->get()->getResultArray();
    }
    public function updateReports(array $rows): void
    {
        foreach ($rows as $row) {
            $data=array_intersect_key($row,array_flip(['status','event_id']));
            if ($data) $this->builder()->where('legacy_id',$row['id'])->update($this->translate($data));
        }
    }
    public function reassign(string $from,string $to): void
    {
        $this->builder()->where('seismic_event_id',$from)->update(['seismic_event_id'=>$to]);
    }
    public function expireAndPurge(string $cutoff, string $purge): void
    {
        $this->db->table('citizen_reports')->where('status', 'pending')->where('reported_at <', $cutoff)
            ->update(['status' => 'expired', 'seismic_event_id' => null]);
        $this->db->table('citizen_reports')->where('created_at <', $purge)->delete();
    }
}
