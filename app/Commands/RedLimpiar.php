<?php

declare(strict_types=1);

namespace App\Commands;


use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class RedLimpiar extends BaseCommand
{
    protected $group = 'Red SIGRA';
    protected $name = 'red:limpiar';
    protected $description = 'Expira alertas y elimina detecciones y entregas antiguas.';
    protected $usage = 'red:limpiar [--dias 7]';
    protected $options = [
        '--dias' => 'Días de retención para detecciones y entregas (por defecto 7).',
    ];

    public function run(array $params)
    {
        $dias = max(1, (int) (CLI::getOption('dias') ?? 7));
        $days=$dias;
        $history=0;
        $db=db_connect();
        [$expiradas,$entregas,$detecciones,$alertas,$dispositivos,$sismos]=\App\Libraries\AzyronAccess::during('red:limpiar',function () use ($days,$history,$db) {
            $db->transBegin();
            try {
                $alerts=new \App\Models\RedAlerts();
                \azyronPersist($alerts,'expirarVencidas');
                $counts=[
                    $db->affectedRows(),
                    \azyronPersist(new \App\Models\RedAlertDeliveries(),'purge',$days),
                    \azyronPersist(new \App\Models\RedDetections(),'purge',$days),
                    \azyronPersist($alerts,'purge',$days),
                    \azyronPersist(new \App\Models\RedDevices(),'purge',$days),
                    $history>0 ? \azyronPersist(new \App\Models\SeismicEvents(),'purge',$history) : 0,
                ];
                if (!$db->transStatus()) throw new \RuntimeException('Maintenance failed');
                $db->transCommit();
                return $counts;
            } catch (\Throwable $error) {
                $db->transRollback();
                throw $error;
            }
        });
        $huerfanas=0;

        CLI::write("Alertas expiradas: {$expiradas}", 'green');
        CLI::write("Entregas eliminadas: {$entregas}", 'green');
        CLI::write("Detecciones eliminadas: {$detecciones}", 'green');
        CLI::write("Alertas antiguas eliminadas: {$alertas}", 'green');
        CLI::write("Entregas huérfanas eliminadas: {$huerfanas}", 'green');
        CLI::write("Dispositivos inactivos eliminados: {$dispositivos}", 'green');
    }
}
