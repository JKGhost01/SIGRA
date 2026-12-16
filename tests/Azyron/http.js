const assert=require('node:assert/strict');
const fs=require('node:fs');
const crypto=require('node:crypto');
const url=process.env.SIGRA_TEST_URL||'http://127.0.0.1:18741/';
const key=fs.readFileSync('.env','utf8').match(/^APP_API_TOKEN = (\w+)/m)[1];
const auth={'X-SIGRA-KEY':key},catalog={Authorization:'Bearer '+key};
async function call(path,status,headers={},body){
    const response=await fetch(url+path,{redirect:'manual',headers,method:body?'POST':'GET',body});
    const data=await response.text();
    assert.equal(response.status,status,path+' received '+response.status+' '+data.slice(0,125));
    console.log(status,path);
    return {data,response};
}
async function api(path,status,headers={},body){
    const {data}=await call(path,status,{'Content-Type':'application/json',...headers},body?JSON.stringify(body):null);
    return JSON.parse(data);
}
async function run(){
    await call('app/Views/red_devices/create/procesor.php',404);
    await call('sismos/delete/test',403);
    await call('sismos/edit/test',403);
    await call('sismos',200);
    await call('sismos/historico',200);
    await call('sismos/detalle/SGC-LOCAL-TEST',200);
    await call('sismos/sync',200);
    await call('red',200);
    for (const prefix of ['api/','api/v1/']) {
        await api(prefix+'sismos/recent',401);
        const result=await api(prefix+'sismos/recent',200,catalog);
        assert(result.events.some(e=>e.id==='SGC-LOCAL-TEST'));
        await api(prefix+'sismos/detalle/SGC-LOCAL-TEST',200,catalog);
        await api(prefix+'red/alertas?lat=4.6&lng=-74',401);
        await api(prefix+'red/alertas?lat=4.6&lng=-74',200,auth);
        await api(prefix+'red/health',200);
        await api(prefix+'red/config',200);
        await api(prefix+'red/red',200);
    }
    const payload={device_uuid:crypto.randomUUID(),latitude:4.6,longitude:-74.1,monitoring_enabled:true};
    await api('api/red/registro',401,{},payload);
    await api('api/red/registro',422,auth,{...payload,latitude:200});
    const device=await api('api/red/registro',200,auth,payload);
    assert.equal(typeof device.device.id,'number');
    assert(device.device_token);
    let headers={...auth,'X-Device-Token':device.device_token};
    await api('api/red/registro',401,auth,payload);
    await api('api/red/estado',401,auth,{});
    await api('api/red/estado',200,headers,{battery_level:50});
    const detection={latitude:4.6,longitude:-74.1,confidence:0.97,detected_at_ms:Date.now()};
    await api('api/red/deteccion',422,headers,{...detection,confidence:2});
    const first=await api('api/red/deteccion',200,headers,detection);
    assert.equal(first.accepted,true);
    const again=await api('api/v1/red/deteccion',200,headers,detection);
    assert.equal(again.accepted,false);
    const renewed=await api('api/v1/red/registro',200,headers,payload);
    assert.equal(renewed.device.id,device.device.id);
    await api('api/red/estado',401,headers,{});
    headers['X-Device-Token']=renewed.device_token;
    await api('api/red/desactivar',200,headers,{});
    await api('api/red/estado',401,headers,{});
    await call('sismos/create',403,{},new URLSearchParams({website:'bad'}));
    const {data,response}=await call('sismos/create',200);
    const cookies=response.headers.getSetCookie().map(x=>x.split(';')[0]).join('; ');
    const value=name=>data.match(new RegExp('name="'+name+'"\\s+value="([^"]+)"'))[1];
    const form=new URLSearchParams({csrf_test_name:value('csrf_test_name'),report_token:value('report_token'),privacy_version:value('privacy_version'),privacy_consent:'1',website:'',latitud:'4.6',longitud:'-74.1',ubicacion:'Bogota local',magnitud:'4.5',fecha_hora:new Date(Date.now()-18000000).toISOString().slice(0,16)});
    await new Promise(r=>setTimeout(r,3200));
    await call('sismos/create',303,{Cookie:cookies},form);
    await call('sismos/create',403,{Cookie:cookies},form);
}
run().catch(e=>{console.error(e.message);process.exitCode=1});
