<?php
defined('APPPATH') || exit;
return new class implements \App\Modules\SeismicIngestion\Domain\Contracts\SeismicSource {
    public function name(): string { return 'SGC'; }
    public function fetch(): array
    {
        $id=getenv('SIGRA_LOCAL_EVENT') ?: 'SGC-LOCAL-TEST';
        if (!preg_match('/^SGC-LOCAL-[A-Z0-9]{4,12}$/D',$id)) throw new LogicException('Fixture ID');
        return [['id'=>$id,'fecha_hora'=>date('Y-m-d H:i:s'),'latitud'=>4.6,'longitud'=>-74.1,
            'magnitud'=>5.1,'profundidad'=>10,'ubicacion'=>'SIMULACIÓN LOCAL','fuente'=>'SGC',
            'estado'=>'automatico','sgc_metadata'=>'{}']];
    }
};
