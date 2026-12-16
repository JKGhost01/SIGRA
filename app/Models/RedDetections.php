<?php
declare(strict_types=1);
namespace App\Models;

require_once APPPATH.'Helpers/azyron_record_helper.php';

final class RedDetections implements \App\Modules\SensorNetwork\Application\Contracts\DetectionRepository
{
    use \App\Helpers\EntityRecord;
    private string $table = 'red_detections';
    private array $allowedFields = ['legacy_id', 'red_device_id', 'device_uuid', 'detected_at_ms', 'received_at_ms', 'latitude', 'longitude', 'accuracy_m', 'sta_lta_ratio', 'peak_accel_mps2', 'dominant_freq_hz', 'duration_ms', 'confidence', 'red_alert_id', 'created_at', 'updated_at'];

    private function rows(): \CodeIgniter\Database\BaseBuilder
    {
        return $this->builder()->select('legacy_id AS id, (SELECT d.legacy_id FROM red_devices d WHERE d.id = red_device_id) AS device_id, device_uuid, detected_at_ms, received_at_ms, latitude, longitude, accuracy_m, sta_lta_ratio, peak_accel_mps2, dominant_freq_hz, duration_ms, confidence, (SELECT a.legacy_id FROM red_alerts a WHERE a.id = red_alert_id) AS cluster_id, created_at, updated_at', false);
    }

    public function insert(array $data): int
    {
        $data['red_device_id']=$this->reference('red_devices',$data['device_id']);
        unset($data['device_id']);
        return $this->storeNumbered($data);
    }

    public function contarDesde(int $sinceMs, ?int $deviceId = null): int
    {
        $q=$this->builder()->where('detected_at_ms >=',$sinceMs);
        if ($deviceId!==null) $q->where('red_device_id',$this->reference('red_devices',$deviceId));
        return $q->countAllResults();
    }
    public function findDuplicate(int $deviceId,int $detectedAtMs): ?array
    {
        return $this->rows()->where('red_device_id',$this->reference('red_devices',$deviceId))
            ->where('detected_at_ms',$detectedAtMs)->get()->getRowArray();
    }
    public function recientes(int $sinceMs,int $untilMs): array
    {
        return $this->rows()->where('detected_at_ms >=',$sinceMs)->where('detected_at_ms <=',$untilMs)
            ->orderBy('detected_at_ms')->get()->getResultArray();
    }
    public function assignCluster(array $ids,int $alertId): void
    {
        if ($ids) $this->builder()->whereIn('legacy_id',$ids)->update(['red_alert_id'=>$this->reference('red_alerts',$alertId)]);
    }

    public function purge(int $days): int
    {
        $cutoff=time()-86400*max(1,$days);
        $this->builder()
            ->where('detected_at_ms <',$cutoff*1000)->delete();
        return $this->db->affectedRows();
    }

    public function publicPoints(int $since): array
    {
        return $this->builder()->select('latitude,longitude,confidence')->where('detected_at_ms >=',$since)
            ->orderBy('detected_at_ms','DESC')->get(80)->getResultArray();
    }
}
