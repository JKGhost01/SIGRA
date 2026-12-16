<?php
declare(strict_types=1);
namespace App\Models;

require_once APPPATH.'Helpers/azyron_record_helper.php';

final class RedAlerts implements \App\Modules\Alerting\Application\Contracts\AlertRepository, \App\Modules\Alerting\Application\Contracts\AlertStatisticsReader
{
    use \App\Helpers\EntityRecord;
    private string $table = 'red_alerts';
    private array $allowedFields = ['legacy_id', 'alert_uuid', 'source', 'source_id', 'status', 'latitude', 'longitude', 'depth_km', 'magnitude_estimated', 'confidence', 'detection_count', 'device_count', 'radius_km', 'origin_time_ms', 'expires_at', 'details', 'created_at', 'updated_at'];

    private function rows(): \CodeIgniter\Database\BaseBuilder
    {
        return $this->builder()->select('legacy_id AS id, alert_uuid, source, source_id, status, latitude, longitude, depth_km, magnitude_estimated, confidence, detection_count, device_count, radius_km, origin_time_ms, expires_at, details, created_at, updated_at', false);
    }

    public function insert(array $data): int
    {
        return $this->storeNumbered($data);
    }

    public function update(int $id, array $data): void
    {
        $blocked=['id','legacy_id','red_device_id','red_alert_id','device_uuid','alert_uuid','created_at'];

        if (array_diff(array_keys($data), $this->allowedFields) || array_intersect(array_keys($data), $blocked)) {
            throw new \InvalidArgumentException('Invalid update');
        }
        $data['updated_at']=gmdate('Y-m-d H:i:s');
        $query=$this->builder()->where('legacy_id',$id);
        $cancelling=($data['status']??null)==='cancelled';
        if ($cancelling) $query->where('status','active');
        if (!$query->update($data) || ($cancelling && $this->db->affectedRows()!==1)) throw new \RuntimeException('Update failed');
    }

    public function find(int $id): ?array
    {
        return $this->rows()->where('legacy_id',$id)->get()->getRowArray();
    }
    public function activas(int $limite = 20): array
    {
        return $this->rows()->where('status', 'active')
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->orderBy('created_at', 'DESC')
            ->get($limite)->getResultArray();
    }

    public function buscarPorUuid(string $uuid): ?array
    {
        return $this->rows()->where('alert_uuid', $uuid)->get()->getRowArray();
    }

    public function buscarPorSource(string $source, string $sourceId): ?array
    {
        return $this->rows()->where('source', $source)
            ->where('source_id', $sourceId)
            ->get()->getRowArray();
    }

    /**
     * Alerta reciente y cercana para evitar duplicados por el mismo evento.
     */
    public function recienteCercana(float $lat, float $lng, float $radioKm, int $segundos = 90, string $source = 'crowd'): ?array
    {
        $desde = date('Y-m-d H:i:s', time() - $segundos);
        $grados = $radioKm / 111.0;

        $candidatas = $this->rows()->where('source', $source)
            ->where('created_at >=', $desde)
            ->where('latitude >=', $lat - $grados)
            ->where('latitude <=', $lat + $grados)
            ->where('longitude >=', $lng - $grados)
            ->where('longitude <=', $lng + $grados)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        foreach ($candidatas as $alerta) {
            $distancia = self::distanciaKm(
                $lat,
                $lng,
                (float) $alerta['latitude'],
                (float) $alerta['longitude'],
            );
            if ($distancia <= $radioKm) {
                return $alerta;
            }
        }

        return null;
    }


    public static function distanciaKm(float $a,float $b,float $c,float $d): float
    {
        return \App\Shared\Domain\GeoDistance::km($a,$b,$c,$d);
    }
    public function expirarVencidas(): void
    {
        $this->builder()->where('status','active')->where('expires_at <',date('Y-m-d H:i:s'))->update(['status'=>'expired']);
    }
    public function countActive(): int
    {
        return $this->builder()->where('status','active')->where('expires_at >=',date('Y-m-d H:i:s'))->countAllResults();
    }
    public function summary(string $since): array
    {
        $recent=$this->rows()->orderBy('created_at','DESC')->get(10)->getResultArray();
        return ['count'=>$this->builder()->where('created_at >=',$since)->countAllResults(),'last'=>$recent[0]??null,'recent'=>$recent];
    }

    public function purge(int $days): int
    {
        $cutoff=time()-86400*max(1,$days);
        $this->builder()->where('NOT EXISTS (SELECT 1 FROM red_detections x WHERE x.red_alert_id=red_alerts.id)',null,false)->where('NOT EXISTS (SELECT 1 FROM red_alert_deliveries x WHERE x.red_alert_id=red_alerts.id)',null,false)
            ->where('expires_at <',date('Y-m-d H:i:s',$cutoff))->delete();
        return $this->db->affectedRows();
    }
}
