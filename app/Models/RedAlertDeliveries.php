<?php
declare(strict_types=1);
namespace App\Models;

require_once APPPATH.'Helpers/azyron_record_helper.php';

final class RedAlertDeliveries implements \App\Modules\Alerting\Application\Contracts\DeliveryRepository
{
    use \App\Helpers\EntityRecord;
    private string $table = 'red_alert_deliveries';
    private array $allowedFields = ['legacy_id', 'red_alert_id', 'red_device_id', 'distance_km', 'seconds_to_s_wave', 'channel', 'status', 'sent_at', 'seen_at', 'error_message', 'created_at', 'updated_at'];

    private function rows(): \CodeIgniter\Database\BaseBuilder
    {
        return $this->builder()->select('legacy_id AS id, (SELECT a.legacy_id FROM red_alerts a WHERE a.id = red_alert_id) AS alert_id, (SELECT d.legacy_id FROM red_devices d WHERE d.id = red_device_id) AS device_id, distance_km, seconds_to_s_wave, channel, status, sent_at, seen_at, error_message, created_at, updated_at', false);
    }

    public function insert(array $data): int
    {
        $data['red_device_id']=$this->reference('red_devices',$data['device_id']);
        unset($data['device_id']);
        $data['red_alert_id']=$this->reference('red_alerts',$data['alert_id']);
        unset($data['alert_id']);
        return $this->storeNumbered($data);
    }

    public function update(int $id, array $data): void
    {
        $blocked=['id','legacy_id','red_device_id','red_alert_id','device_uuid','alert_uuid','created_at'];

        if (array_diff(array_keys($data), ['channel','status','sent_at','seen_at','error_message']) || array_intersect(array_keys($data), $blocked)) {
            throw new \InvalidArgumentException('Invalid update');
        }
        $data['updated_at']=gmdate('Y-m-d H:i:s');
        if (!$this->builder()->where('legacy_id',$id)->update($data)) throw new \RuntimeException('Update failed');
    }

    public function find(int $id): ?array
    {
        return $this->rows()->where('legacy_id',$id)->get()->getRowArray();
    }
    public function findDelivery(int $alertId,int $deviceId): ?array
    {
        return $this->rows()->where('red_device_id',$this->reference('red_devices',$deviceId))
            ->where('red_alert_id',$this->reference('red_alerts',$alertId))->get()->getRowArray();
    }
    public function marcarVistas(int $deviceId,array $ids): void
    {
        if ($ids) $this->builder()->where('red_device_id',$this->reference('red_devices',$deviceId))
            ->whereIn('red_alert_id',array_map(fn($n)=>$this->reference('red_alerts',$n),$ids))
            ->where('seen_at',null)->update(['seen_at'=>date('Y-m-d H:i:s')]);
    }

    public function purge(int $days): int
    {
        $cutoff=time()-86400*max(1,$days);
        $this->builder()
            ->where('created_at <',date('Y-m-d H:i:s',$cutoff))->delete();
        return $this->db->affectedRows();
    }
}
