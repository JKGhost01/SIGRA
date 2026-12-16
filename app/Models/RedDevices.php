<?php
declare(strict_types=1);
namespace App\Models;

require_once APPPATH.'Helpers/azyron_record_helper.php';

final class RedDevices implements \App\Modules\SensorNetwork\Application\Contracts\DeviceRepository
{
    use \App\Helpers\EntityRecord;
    private string $table = 'red_devices';
    private array $allowedFields = ['legacy_id', 'device_uuid', 'device_token_hash', 'platform', 'manufacturer', 'model', 'os_version', 'app_version', 'fcm_token', 'latitude', 'longitude', 'location_accuracy_m', 'location_updated_at', 'monitoring_enabled', 'notifications_enabled', 'alert_radius_km', 'min_magnitude', 'battery_level', 'last_seen_at', 'last_detection_at', 'status', 'created_at', 'updated_at'];

    private function rows(): \CodeIgniter\Database\BaseBuilder
    {
        return $this->builder()->select('legacy_id AS id, device_uuid, device_token_hash, platform, manufacturer, model, os_version, app_version, fcm_token, latitude, longitude, location_accuracy_m, location_updated_at, monitoring_enabled, notifications_enabled, alert_radius_km, min_magnitude, battery_level, last_seen_at, last_detection_at, status, created_at, updated_at', false);
    }

    public function insert(array $data): int
    {
        return $this->storeNumbered($data);
    }

    public function update(int $id, array $data): void
    {
        $blocked=['id','legacy_id','red_device_id','red_alert_id','device_uuid','alert_uuid','created_at'];
        if (isset($data['device_uuid']) && $this->table==='red_devices' && $this->find($id)['device_uuid']===$data['device_uuid']) unset($data['device_uuid']);
        if (array_diff(array_keys($data), $this->allowedFields) || array_intersect(array_keys($data), $blocked)) {
            throw new \InvalidArgumentException('Invalid update');
        }
        $data['updated_at']=gmdate('Y-m-d H:i:s');
        $query=$this->builder()->where('legacy_id',$id);
        if (!isset($data['device_token_hash'])) $query->where('status','active');
        if (!$query->update($data)) throw new \RuntimeException('Update failed');
    }

    public function find(int $id): ?array
    {
        return $this->rows()->where('legacy_id',$id)->get()->getRowArray();
    }
    public function buscarPorUuid(string $uuid): ?array
    {
        return $this->rows()->where('device_uuid', $uuid)->get()->getRowArray();
    }

    public function buscarPorToken(string $tokenHash): ?array
    {
        return $this->rows()->where('device_token_hash', $tokenHash)
            ->where('status', 'active')
            ->get()->getRowArray();
    }

    /**
     * Teléfonos activos con ubicación reciente.
     *
     * @return list<array<string, mixed>>
     */
    public function activosRecientes(int $minutos = 10): array
    {
        return $this->rows()->where('status', 'active')
            ->where('last_seen_at >=', date('Y-m-d H:i:s', time() - ($minutos * 60)))
            ->where('latitude IS NOT NULL')
            ->where('longitude IS NOT NULL')
            ->get()->getResultArray();
    }

    /**
     * Suscriptores potenciales de una alerta.
     *
     * @return list<array<string, mixed>>
     */
    public function candidatosParaAlerta(float $magnitud, int $minutos = 10): array
    {
        return $this->rows()->where('status', 'active')
            ->where('notifications_enabled', 1)
            ->where('last_seen_at >=', date('Y-m-d H:i:s', time() - ($minutos * 60)))
            ->where('latitude IS NOT NULL')
            ->where('longitude IS NOT NULL')
            ->where('min_magnitude <=', $magnitud)
            ->get()->getResultArray();
    }

    public function purge(int $days): int
    {
        $cutoff=time()-86400*max(1,$days);
        $this->builder()->where('status','inactive')->where('NOT EXISTS (SELECT 1 FROM red_detections x WHERE x.red_device_id=red_devices.id)',null,false)->where('NOT EXISTS (SELECT 1 FROM red_alert_deliveries x WHERE x.red_device_id=red_devices.id)',null,false)
            ->where('updated_at <',date('Y-m-d H:i:s',$cutoff))->delete();
        return $this->db->affectedRows();
    }

    public function activity(string $since): array
    {
        $active=fn()=>$this->builder()->where('status','active');
        return [
            $active()->countAllResults(),
            $active()->where('last_seen_at >=',$since)->countAllResults(),
            $active()->where('last_seen_at >=',$since)->where('monitoring_enabled',1)->countAllResults(),
        ];
    }
}
