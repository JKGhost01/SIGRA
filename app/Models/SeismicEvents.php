<?php
declare(strict_types=1);
namespace App\Models;

use App\Modules\SeismicCatalog\Application\Contracts\SeismicEventReader;
use App\Modules\SeismicCatalog\Application\DTO\SeismicEventDTO;
use App\Modules\SeismicCatalog\Application\Queries\ListEvents\ListEventsQuery;



require_once APPPATH.'Helpers/azyron_record_helper.php';

final class SeismicEvents implements SeismicEventReader, \App\Modules\SeismicCatalog\Application\Contracts\ReportEvidenceCatalog
{
    use \App\Helpers\EntityRecord;
    private string $table = 'seismic_events';
    private array $allowedFields = ['external_id', 'occurred_at', 'latitude', 'longitude', 'magnitude', 'depth_km', 'location', 'source', 'status', 'sgc_metadata', 'created_at', 'updated_at', 'citizen_reports_count', 'canonical_seismic_event_id'];

    public const VENTANA_EVENTOS_HORAS = 120;
    public const VENTANA_SGC_OFICIAL_HORAS = 120;
    private const FIELDS = [
        'id' => 'external_id',
        'fecha_hora' => 'occurred_at',
        'latitud' => 'latitude',
        'longitud' => 'longitude',
        'magnitud' => 'magnitude',
        'profundidad' => 'depth_km',
        'ubicacion' => 'location',
        'fuente' => 'source',
        'estado' => 'status',
        'sgc_metadata' => 'sgc_metadata',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'citizen_reports_count' => 'citizen_reports_count',
    ];
    private function projection(): string
    {
        return 'external_id AS id, occurred_at AS fecha_hora, latitude AS latitud, longitude AS longitud, magnitude AS magnitud, depth_km AS profundidad, location AS ubicacion, source AS fuente, status AS estado, sgc_metadata AS sgc_metadata, created_at AS created_at, updated_at AS updated_at, citizen_reports_count AS citizen_reports_count';
    }
    private function physical(array $data): array
    {
        $row=[];
        foreach (self::FIELDS as $old=>$new) if (array_key_exists($old,$data)) $row[$new]=$data[$old];
        return $row;
    }
    private function eventosPublicos(\CodeIgniter\Database\BaseBuilder $query): \CodeIgniter\Database\BaseBuilder
    {
        return $query->select($this->projection(),false)->where('canonical_seismic_event_id', null)->whereIn('source', ['SGC', 'USGS', 'EMSC', 'GEONET', 'GEOFON', 'INGV'])->notLike('external_id', 'SGI', 'after');
    }

    public function obtenerTodos(): array
    {
        return $this->eventosPublicos($this->builder())->orderBy('occurred_at','DESC')->get()->getResultArray();
    }

    /**
     * Trae los eventos de la ventana activa del mapa.
     *
     * El feed oficial del SGC publica un resumen de cinco días, así que
     * la ventana activa debe respetar esa misma longitud para evitar que
     * los eventos desaparezcan del listado sin que se hayan borrado.
     */
    public function obtenerRecientes(int $horas = self::VENTANA_EVENTOS_HORAS): array
    {
        return $this->obtenerRecientesFiltrados($horas);
    }

    /**
     * Igual que obtenerRecientes, con filtros para la API móvil y para
     * el filtro de radio del navegador.
     *
     * El filtro geográfico se aplica en PHP sobre la ventana temporal:
     * la tabla conserva pocos cientos de eventos por ventana y así el
     * cálculo de distancia (Haversine) es exacto incluso cerca de la
     * línea internacional de cambio de fecha.
     *
     * @param string $orden fecha|distancia|magnitud
     */
    public function obtenerRecientesFiltrados(
        int $horas = self::VENTANA_EVENTOS_HORAS,
        ?int $limite = null,
        ?float $minMagnitud = null,
        string $fuente = '',
        ?float $origenLat = null,
        ?float $origenLng = null,
        ?float $radioKm = null,
        string $orden = 'fecha',
    ): array {
        $desde = date('Y-m-d H:i:s', time() - ($horas * 3600));
        $hasta = date('Y-m-d H:i:s');

        $consulta = $this->eventosPublicos($this->builder())
            ->where('occurred_at >=', $desde)
            ->where('occurred_at <=', $hasta);

        if ($minMagnitud !== null) {
            $consulta->where('magnitude >=', $minMagnitud);
        }
        $filas = $consulta->orderBy('occurred_at', 'DESC')->get()->getResultArray();
        if ($fuente !== '') {
            $filas = array_values(array_filter($filas, static fn(array $row): bool =>
                in_array($fuente, \App\Modules\SeismicCatalog\Domain\Services\SourceProvenance::sources($row), true)));
        }

        $filtrarPorRadio = $origenLat !== null && $origenLng !== null && $radioKm !== null && $radioKm > 0;
        if ($filtrarPorRadio) {
            $filas = array_values(array_filter(
                $filas,
                fn (array $fila): bool => self::distanciaKm(
                    $origenLat,
                    $origenLng,
                    (float) $fila['latitud'],
                    (float) $fila['longitud'],
                ) <= $radioKm,
            ));
        }

        if ($filtrarPorRadio || $orden === 'distancia') {
            foreach ($filas as &$fila) {
                if ($origenLat === null || $origenLng === null) {
                    $fila['distancia_km'] = null;

                    continue;
                }

                $fila['distancia_km'] = round(self::distanciaKm(
                    $origenLat,
                    $origenLng,
                    (float) $fila['latitud'],
                    (float) $fila['longitud'],
                ), 1);
            }
            unset($fila);
        }

        if ($orden === 'distancia' && $origenLat !== null && $origenLng !== null) {
            usort($filas, static fn (array $a, array $b): int => ($a['distancia_km'] ?? 0) <=> ($b['distancia_km'] ?? 0));
        } elseif ($orden === 'magnitud') {
            usort($filas, static fn (array $a, array $b): int => (float) $b['magnitud'] <=> (float) $a['magnitud']);
        }

        if ($limite !== null && $limite > 0) {
            $filas = array_slice($filas, 0, $limite);
        }

        return $filas;
    }

    /**
     * Distancia aproximada en kilómetros entre dos coordenadas.
     */
    public static function distanciaKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        return \App\Shared\Domain\GeoDistance::km($lat1, $lng1, $lat2, $lng2);
    }

    /**
     * Guarda eventos normalizados de cualquier fuente sin duplicarlos.
     *
     * Hace una sola lectura por lote y solo escribe las filas nuevas o
     * realmente modificadas (el feed se consulta cada pocos segundos).
     *
     * @param list<array<string, mixed>> $eventos
     */
    public function guardarEventos(array $eventos): int
    {
        $filas = [];

        foreach ($eventos as $evento) {
            $id = trim((string) ($evento['id'] ?? ''));
            if ($id === '') {
                continue;
            }

            // Stored snapshots include counters and alias state that do not belong
            // to provider observations. Mixing those columns with fresh rows breaks
            // updateBatch() and can overwrite independently maintained evidence.
            $evento = array_intersect_key($evento, array_slice(self::FIELDS,0,10,true));
            $evento['id'] = $id;
            $filas[$id] = $evento;
        }

        if ($filas === []) {
            return 0;
        }

        $existentes = $this->obtenerResumenPorIds(array_keys($filas));
        $ahora = date('Y-m-d H:i:s');
        $insertar = [];
        $actualizar = [];

        foreach ($filas as $id => $evento) {
            $evento['updated_at'] = $ahora;

            if (! isset($existentes[$id])) {
                $evento['created_at'] = $ahora;
                $insertar[] = $evento;

                continue;
            }

            $evento = \App\Modules\SeismicCatalog\Domain\Services\SourceProvenance::retain($existentes[$id], $evento);
            if ($this->cambioRespectoA($existentes[$id], $evento)) {
                $actualizar[] = $evento;
            }
        }

        if ($insertar !== []) {
            foreach ($insertar as $row) $this->storeRow($this->physical($row));
        }
        if ($actualizar !== []) {
            $this->builder()->updateBatch(array_map($this->physical(...),$actualizar), 'external_id', 200);
        }

        return count($insertar) + count($actualizar);
    }

    /**
     * @deprecated Usa guardarEventos(); se conserva por compatibilidad.
     *
     * @param list<array<string, mixed>> $eventos
     */
    public function guardarEventosSgc(array $eventos): int
    {
        return $this->guardarEventos($eventos);
    }

    /**
     * @param list<string> $ids
     * @return array<string, array<string, mixed>>
     */
    private function obtenerResumenPorIds(array $ids): array
    {
        $resumen = [];

        foreach (array_chunk($ids, 500) as $lote) {
            $filas = $this->builder()
                ->select($this->projection(),false)
                ->whereIn('external_id', $lote)
                ->get()
                ->getResultArray();

            foreach ($filas as $fila) {
                $resumen[(string) $fila['id']] = $fila;
            }
        }

        return $resumen;
    }

    /**
     * @param array<string, mixed> $anterior
     * @param array<string, mixed> $nuevo
     */
    private function cambioRespectoA(array $anterior, array $nuevo): bool
    {
        $numericos = ['latitud', 'longitud', 'magnitud', 'profundidad'];

        foreach ($numericos as $campo) {
            if (abs((float) ($anterior[$campo] ?? 0) - (float) ($nuevo[$campo] ?? 0)) > 0.0000001) {
                return true;
            }
        }

        foreach (['fecha_hora', 'ubicacion', 'fuente', 'estado', 'sgc_metadata'] as $campo) {
            if ((string) ($anterior[$campo] ?? '') !== (string) ($nuevo[$campo] ?? '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, string|null> $filtros
     */
    private function consultaHistorico(array $filtros): \CodeIgniter\Database\BaseBuilder
    {
        $consulta = $this->eventosPublicos($this->builder());

        if (!empty($filtros['desde'])) {
            $consulta->where('occurred_at >=', $filtros['desde'] . ' 00:00:00');
        }
        if (!empty($filtros['hasta'])) {
            $consulta->where('occurred_at <=', $filtros['hasta'] . ' 23:59:59');
        }

        return $consulta;
    }

    public function contarHistorico(array $filtros): int
    {
        return $this->consultaHistorico($filtros)->countAllResults();
    }

    public function obtenerHistorico(array $filtros, string $orden, string $direccion, int $limite = 500, int $offset = 0): array
    {
        $consulta = $this->consultaHistorico($filtros);
        if ($limite > 0) $consulta->limit($limite, max(0, $offset));

        return $consulta
            ->orderBy(self::FIELDS[$orden] ?? 'occurred_at', $direccion)
            ->orderBy('external_id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Trae un sismo por su ID alfanumérico.
     */
    public function obtenerPorId(string $id): ?array
    {
        $row = $this->builder()->where('external_id', $id)->get()->getRowArray();
        if (!empty($row['canonical_seismic_event_id'])) {
            return $this->eventosPublicos($this->builder())->where('id', $row['canonical_seismic_event_id'])->get()->getRowArray();
        }
        $matches = $this->eventosPublicos($this->builder())->groupStart()->where('external_id', $id)
            ->orLike('sgc_metadata', $id)->groupEnd()->get()->getResultArray();
        foreach ($matches as $match) {
            if ((string) $match['id'] === $id) return $match;
            foreach (\App\Modules\SeismicCatalog\Domain\Services\SourceProvenance::references($match) as $ref) {
                if (($ref['event_id'] ?? null) === $id || $ref['source_event_id'] === $id) return $match;
            }
        }
        return null;
    }

    /** Candidate rows for persistence-time correlation, including known identities after large revisions. */
    public function obtenerParaConsolidar(array $events, int $seconds): array
    {
        if ($events === []) return [];
        $times = array_filter(array_map(static fn(array $e) => strtotime((string) ($e['fecha_hora'] ?? '')), $events), static fn($t) => $t !== false);
        $query = $this->eventosPublicos($this->builder())->groupStart();
        if ($times !== []) {
            $query->groupStart()->where('occurred_at >=', date('Y-m-d H:i:s', min($times) - $seconds))
                ->where('occurred_at <=', date('Y-m-d H:i:s', max($times) + $seconds))->groupEnd();
        } else {
            $query->whereIn('external_id', array_column($events, 'id'));
        }
        $query->orWhereIn('external_id', array_column($events, 'id'));
        foreach ($events as $event) {
            foreach (\App\Modules\SeismicCatalog\Domain\Services\SourceProvenance::references($event) as $ref) {
                $query->orLike('sgc_metadata', $ref['source_event_id']);
            }
        }
        return $query->groupEnd()->get()->getResultArray();
    }

    public function sgcEvents(string $since): array
    {
        return $this->eventosPublicos($this->builder())->where('source','SGC')->where('occurred_at >=',$since)->get()->getResultArray();
    }

    public function updateCounts(array $rows): void
    {
        foreach ($rows as $row) $this->builder()->where('external_id',$row['id'])->update(['citizen_reports_count'=>$row['citizen_reports_count']]);
    }

    public function link(string $alias, string $canonical): ?array
    {
        $from=$this->builder()->where('external_id',$alias)->get()->getRowArray()['id']??null;
        if (!$from) return null;
        $to=$this->reference('seismic_events',$canonical);
        if ($from===$to || $this->builder()->where('id',$to)->where('canonical_seismic_event_id IS NOT NULL')->countAllResults()) {
            throw new \DomainException('Invalid canonical event');
        }
        $this->builder()->where('id',$from)->orWhere('canonical_seismic_event_id',$from)->update(['canonical_seismic_event_id'=>$to]);
        return [$from,$to];
    }

    public function recount(string $to): void
    {
        $count=$this->db->table('citizen_reports')->where('seismic_event_id',$to)->where('status','confirmed')->countAllResults();
        $this->builder()->where('id',$to)->update(['citizen_reports_count'=>$count]);
    }

    public function purge(int $days): int
    {
        $cutoff=time()-86400*max(1,$days);
        $this->builder()->where('NOT EXISTS (SELECT 1 FROM citizen_reports x WHERE x.seismic_event_id=seismic_events.id)',null,false)->where('id NOT IN (SELECT parent FROM (SELECT DISTINCT canonical_seismic_event_id AS parent FROM seismic_events WHERE canonical_seismic_event_id IS NOT NULL) AS refs)',null,false)
            ->where('occurred_at <',date('Y-m-d H:i:s',$cutoff))->delete();
        return $this->db->affectedRows();
    }
    public function list(ListEventsQuery $q): array
    {
        return $this->records($this->obtenerRecientesFiltrados($q->hours, $q->limit, $q->minMagnitude,
            $q->source, $q->latitude, $q->longitude, $q->radiusKm, $q->order));
    }
    public function recent(int $hours): array { return $this->records($this->obtenerRecientes($hours)); }
    public function get(string $id): ?SeismicEventDTO
    {
        $row = $this->obtenerPorId($id);
        return $row === null ? null : new SeismicEventDTO($row);
    }
    public function history(array $filters, string $order, string $direction, int $limit = 500, int $offset = 0): array
    {
        return $this->records($this->obtenerHistorico($filters, $order, $direction, $limit, $offset));
    }
    public function countHistory(array $filters): int { return $this->contarHistorico($filters); }
    private function records(array $rows): array { return array_map(static fn(array $r) => new SeismicEventDTO($r), $rows); }

    public function transaction(callable $operation): int
    {
        $db = $this->db;
        $lock = 'sigra-reports:' . substr(hash('sha256', $db->database), 0, 40);
        if ((int) $db->query('SELECT GET_LOCK(?, 15) AS acquired', [$lock])->getRowArray()['acquired'] !== 1) {
            throw new \RuntimeException('Cannot lock catalog refresh.');
        }
        try {
            if (!$db->transBegin()) throw new \RuntimeException('Cannot start catalog transaction.');
            $saved = $operation();
            if (!$db->transStatus()) throw new \RuntimeException('Catalog transaction failed.');
            if (!$db->transCommit()) throw new \RuntimeException('Commit failed');
            return $saved;
        } catch (\Throwable $error) { $db->transRollback(); throw $error; }
        finally { $db->query('SELECT RELEASE_LOCK(?)', [$lock]); }
    }
}
