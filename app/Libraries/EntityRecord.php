<?php

declare(strict_types=1);
namespace App\Libraries;

require_once APPPATH.'Helpers/azyron_id_helper.php';

trait EntityRecord
{
    private string $primaryKey = 'id';
    public readonly \CodeIgniter\Database\BaseConnection $db;

    public function __construct(?\CodeIgniter\Database\BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        if ($this->db->database !== 'sigra_azyron_test' || $this->db->hostname !== '127.0.0.1') {
            throw new \LogicException('Only the isolated SIGRA target is enabled');
        }
    }

    private function builder(): \CodeIgniter\Database\BaseBuilder
    {
        return $this->db->table($this->table);
    }

    private function storeRow(array $row): string
    {
        if (array_diff(array_keys($row), $this->allowedFields)) {
            throw new \InvalidArgumentException('Unexpected database field');
        }
        $row += ['created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s')];
        return insertWithGeneratedId(function (string $id) use ($row): void {
            if (!$this->builder()->insert(['id'=>$id]+$row)) {
                $error=$this->db->error();
                throw new \RuntimeException($error['message'], (int)$error['code']);
            }
        });
    }

    private function storeNumbered(array $row): int
    {
        $dir=WRITEPATH.'legacy-sequences';
        if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) throw new \RuntimeException('Sequence storage unavailable');
        $max=$this->builder()->selectMax('legacy_id')->get()->getRowArray()['legacy_id'];
        $legacy=reserveLegacyId($this->table, (int)$max, $dir);
        $this->storeRow(['legacy_id'=>$legacy]+$row);
        return $legacy;
    }

    private function reference(string $table, int|string $value): string
    {
        $key=$table==='seismic_events'?'external_id':'legacy_id';
        $id=$this->db->table($table)->select('id')->where($key,$value)->get()->getRowArray()['id'] ?? null;
        if (!$id) throw new \DomainException('Reference not found');
        return $id;
    }
}
