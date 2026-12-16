<?php
declare(strict_types=1);
namespace App\Commands;

use CodeIgniter\CLI\{BaseCommand,CLI};

final class ArchitectureAudit extends BaseCommand
{
    protected $group='SIGRA';
    protected $name='architecture:audit';
    protected $description='Compare isolated schema, MVC, explicit routes and permissions with the approved design.';
    private array $errors=[];

    private function verify(bool $ok,string $message): void
    {
        if (!$ok) $this->errors[]=$message;
    }

    private function same(array $expected,array $actual,string $label): void
    {
        sort($expected);sort($actual);
        $this->verify($expected===$actual,$label.' missing '.implode(',',array_diff($expected,$actual)).' unexpected '.implode(',',array_diff($actual,$expected)));
    }

    private function names(string $directory): array
    {
        return array_values(array_diff(scandir($directory)?:[],['.','..','.gitkeep','index.html']));
    }

    public function run(array $params): int
    {
        $db=db_connect();
        if ($db->database!=='sigra_azyron_test' || $db->hostname!=='127.0.0.1') return EXIT_ERROR;
        $this->verify(!is_dir(APPPATH.'Modules'),'Legacy functional Modules tree must be removed');
        $this->verify(!is_dir(APPPATH.'Shared'),'Legacy Shared parallel layer must be removed');
        $this->verify(!is_dir(ROOTPATH.'legacy/app'),'Legacy application archive must not remain in the active project tree');
        foreach (['CitizenReportService.php','RedNetworkService.php','QuakeSyncService.php'] as $wrapper) $this->verify(!is_file(APPPATH.'Libraries/'.$wrapper),'Legacy use-case facade remains: '.$wrapper);
        foreach (['SigraSync'=>'sigra:sync','RedEstado'=>'red:estado','CancelAlert'=>'sigra:alert-cancel','RedLimpiar'=>'red:limpiar','SigraDbOptimize'=>'sigra:db-optimize'] as $command=>$flow) {
            $source=is_file(APPPATH.'Commands/'.$command.'.php')?file_get_contents(APPPATH.'Commands/'.$command.'.php'):'';
            $this->verify(str_contains($source,'AzyronAccess::during(\''.$flow.'\''),'CLI flow lacks its protected MVC entry: '.$flow);
        }
        $active=new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(APPPATH));
        foreach ($active as $file) {
            if ($file->getExtension()!=='php') continue;
            $source=file_get_contents($file->getPathname());
            $this->verify(!str_contains($source,'App\\Modules\\') && !str_contains($source,'App\\Shared\\'),$file->getPathname().' depends on a legacy architecture namespace');
        }
        $doc=file_get_contents(ROOTPATH.'docs/migration/TARGET_DATABASE.md');
        if (!preg_match('/~~~sql\s+(CREATE TABLE .+?)\s*~~~/s',$doc,$sql)) return EXIT_ERROR;
        preg_match_all('/CREATE TABLE (\w+) \(\R(.+?)\R\) ENGINE/s',$sql[1],$tables,PREG_SET_ORDER);
        $expected=array_column($tables,1);
        $this->verify(count($expected)===8,'Expected eight entities');
        $this->same($expected,$db->listTables(),'Database');
        $this->same($expected,$this->names(APPPATH.'Views'),'Views');
        $ops=['list','create','delete','edit','view'];
        $files=['index.php','deny.php','form.php','validator.php','procesor.php'];
        $perms=[];$classes=[];$counts=[0,0,0,0];
        foreach ($tables as [,$table,$body]) {
            $class=str_replace(' ','',ucwords(str_replace('_',' ',$table)));
            $classes[]=$class.'.php';
            if (!$db->tableExists($table)) continue;
            $actual=$db->query('SHOW CREATE TABLE '.$db->escapeIdentifiers($table))->getRowArray()['Create Table'];
            $this->verify(!str_contains($actual,'AUTO_INCREMENT'),$table.' autoincrement');
            $this->verify(str_contains($actual,'ENGINE=InnoDB'),$table.' engine');
            $columns=$db->query("SHOW FULL COLUMNS FROM $table")->getResultArray();
            preg_match_all('/^  (\w+) ((?:CHAR|VARCHAR|DATETIME|DECIMAL|INT|SMALLINT|BIGINT|FLOAT|TINYINT|TEXT)[^\r\n]*)/m',$body,$decl,PREG_SET_ORDER);
            $this->same(array_column($decl,1),array_column($columns,'Field'),$table.' columns');
            $counts[0]+=count($columns);
            foreach ($decl as [,$field,$spec]) {
                $row=array_column($columns,null,'Field')[$field]??null;
                if (!$row) continue;
                $type=strtolower(explode(' ',$spec)[0]);
                $native=$row['Type'];
                if (!str_contains($type,'(')) $native=preg_replace('/\(\d+\)/','',$native);
                $this->verify($native===$type.(str_contains($spec,'UNSIGNED')?' unsigned':'') &&
                    ($row['Null']==='NO')===str_contains($spec,'NOT NULL'),"$table.$field type/null");
                if (str_contains($spec,'ascii_bin')) $this->verify($row['Collation']==='ascii_bin',"$table.$field collation");
                $default=preg_match("/DEFAULT ([^, ]+)/",$spec,$m)?trim($m[1],"'"):null;
                if ($default==='NULL') $default=null;
                $this->verify($default===$row['Default'] || (is_numeric($default)&&is_numeric($row['Default'])&&(float)$default===(float)$row['Default']),"$table.$field default");
            }
            $keys=[];
            foreach ($db->query("SHOW INDEX FROM $table")->getResultArray() as $k) {
                $keys[$k['Key_name'].'/'.(int)$k['Non_unique']][]=$k['Column_name'];
            }
            preg_match_all('/^  (PRIMARY |UNIQUE )?KEY(?: (\w+))? \(([^)]+)\)/m',$body,$decl,PREG_SET_ORDER);
            $counts[1]+=count($keys);
            $this->verify(count($keys)===count($decl),"$table index count");
            foreach ($decl as [,$kind,$name,$cols]) {
                $signature=($name?:'PRIMARY').'/'.($kind===''?'1':'0');
                $this->verify(($keys[$signature]??[])===explode(', ',$cols),"$table index $signature");
            }
            preg_match_all('/CONSTRAINT (\w+) FOREIGN KEY \((\w+)\) REFERENCES (\w+) \(id\)/',$body,$fk,PREG_SET_ORDER);
            $constraints=$db->query("SELECT k.CONSTRAINT_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE
                FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                ON k.TABLE_SCHEMA=r.CONSTRAINT_SCHEMA AND k.CONSTRAINT_NAME=r.CONSTRAINT_NAME AND k.TABLE_NAME=r.TABLE_NAME
                WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME=?",[$table])->getResultArray();
            $counts[2]+=count($constraints);
            foreach ($fk as [,$name,$column,$parent]) {
                $rule=array_column($constraints,null,'CONSTRAINT_NAME')[$name]??[];
                $this->verify(array_values($rule)===[$name,$column,$parent,'id','RESTRICT','RESTRICT'],"$table FK $name");
            }
            preg_match_all('/CONSTRAINT (\w+) CHECK /',$body,$checks);
            $physical=$db->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND CONSTRAINT_TYPE='CHECK'",[$table])->getResultArray();
            $counts[3]+=count($physical);
            $this->same($checks[1],array_column($physical,'CONSTRAINT_NAME'),"$table checks");
            $model=APPPATH."Models/$class.php";
            $controller=APPPATH."Controllers/$class.php";
            if (!is_file($model)||!is_file($controller)) { $this->errors[]=$class.' incomplete';continue; }
            $src=file_get_contents($controller);
            preg_match_all('/public function (\w+)/',$src,$methods);
            $this->same($ops,$methods[1],$class.' methods');
            $this->verify(!preg_match('/db_connect|->(?:query|table|insert|update|delete|getPost)|\bview\s*\(\x27/',$src),$class.' controller logic');
            $this->verify(str_contains(file_get_contents($model),"\$table = '$table'"),$class.' owner');
            $base=APPPATH."Views/$table/";
            if (!is_dir($base)) { $this->errors[]=$base; continue; }
            $this->same($ops,$this->names($base),$table.' operations');
            foreach ($ops as $op) {
                $perms[]="$table.$op";
                $this->verify(str_contains($src,"dispatchEntity('$table', '$op',"),"$class::$op dispatch");
                if (!is_dir($base.$op)) { $this->errors[]="$table.$op"; continue; }
                $this->same($files,$this->names($base.$op),"$table.$op files");
                foreach ($files as $file) {
                    $path=$base.$op.'/'.$file;
                    if (!is_file($path)) continue;
                    $code=file_get_contents($path);
                    $this->verify(str_contains($code,"defined('APPPATH')"),$path.' direct access');
                    $this->verify(!preg_match('/db_connect|->(?:table|query)\(/',$code),$path.' direct SQL');
                    if ($file==='procesor.php') $this->verify(!preg_match('/getPost|\$_POST|->request|\bview\(/',$code),$path.' raw input');
                    if ($file==='index.php') $this->verify(str_contains($code,'azyronHttp(')&&str_contains($code,"'$table.$op'"),$path.' gate');
                    if ($file==='validator.php'||$file==='form.php') $this->verify(!preg_match('/->(?:insert|update|delete|save|record)\(/',$code),$path.' writes');
                }
            }
        }
        $this->same($classes,$this->names(APPPATH.'Models'),'models');
        $this->same([...$classes,'BaseController.php'],$this->names(APPPATH.'Controllers'),'controllers');
        $this->same($perms,array_keys(azyronPermissions()),'permissions');
        preg_match_all('/^\|(\w+\.\w+)\|(Permitida|Restringida|Denegada)\|/m',file_get_contents(ROOTPATH.'docs/migration/ACCESS_MATRIX.md'),$matrix,PREG_SET_ORDER);
        $this->same($perms,array_column($matrix,1),'matrix');
        foreach ($matrix as [,$perm,$level]) {
            $this->verify((azyronPermissions()[$perm]??null)===['Permitida'=>'public','Restringida'=>'restricted','Denegada'=>'deny'][$level],$perm);
        }
        $this->verify($counts===[122,46,6,14],'Schema totals');
        $router=service('routes'); $router->loadRoutes();
        $this->verify(!config(\Config\Routing::class)->autoRoute,'autorouting');
        foreach (['GET','POST','PUT','PATCH','DELETE','OPTIONS'] as $verb) {
            foreach ($router->getRoutes($verb) as $path=>$handler) {
                if (!is_string($handler)) { $this->errors[]="Unknown handler $path"; continue; }
                $target=explode('/',$handler)[0];
                [$className,$method]=array_pad(explode('::',$target),2,'');
                $this->verify(class_exists($className) && method_exists($className,$method),"$path handler $target");
                $className=ltrim($className,'\\');
                if (str_starts_with($className,'App\\Controllers\\')) {
                    $this->verify(in_array($method,$ops,true) && ($verb!=='GET'||in_array($method,['list','view'],true)
                        || in_array($path,['sismos/create','sismos/edit/([^/]+)','sismos/delete/([^/]+)'],true)),"$verb $path operation");
                } else {
                    $this->verify(str_starts_with($className,'App\\Modules\\System\\Http\\Controllers\\'),"$path non-entity handler");
                }
                $this->verify(is_string($handler)&&!preg_match('~(?:validator|procesor|deny|form)\.php~i',$path.$handler),$verb.' '.$path);
            }
        }
        CLI::write('Columns/indexes/FKs/checks '.implode('/',$counts).' | entities '.count($classes).' | permissions '.count($perms));
        foreach ($this->errors as $error) CLI::error($error);
        if ($this->errors) return EXIT_ERROR;
        CLI::write('Structural checks OK. Functional and human review remain separate.');
        return EXIT_SUCCESS;
    }
}
