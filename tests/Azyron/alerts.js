const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const crypto=require('node:crypto');
const env=require('node:fs').readFileSync('.env','utf8');
assert(env.includes('SIGRA_LOCAL_FIXTURE = true') && env.includes('red.fcmEnabled = false'));
const key=env.match(/^APP_API_TOKEN = (\w+)/m)[1];
const headers={'X-SIGRA-KEY':key,'Content-Type':'application/json'};
const endpoint=process.env.SIGRA_TEST_URL||'http://127.0.0.1:18741/api/v1/red/';
const sql=query=>execFileSync('C:/xampp/mysql/bin/mysql.exe',['--no-defaults','--protocol=TCP','--host=127.0.0.1','--user=root','--database=sigra_azyron_test','-BN','-e',query],{encoding:'utf8'}).trim();
const id='SGC-LOCAL-'+crypto.randomBytes(5).toString('hex').toUpperCase();
const serial=crypto.randomUUID();
async function api(path,body){
    const result=await fetch(endpoint+path,{headers,method:body?'POST':'GET',body:body?JSON.stringify(body):null});
    assert.equal(result.status,200,path);
    return result.json();
}
(async()=>{
    const device=await api('registro',{device_uuid:serial,latitude:4.6,longitude:-74.1,notifications_enabled:true});
    headers['X-Device-Token']=device.device_token;
    try {
        const sync=()=>execFileSync('php',['spark','sigra:sync'],{env:{...process.env,SIGRA_LOCAL_EVENT:id}});
        sync();
        const uuid=sql("SELECT alert_uuid FROM red_alerts WHERE source_id='"+id+"'");
        assert.match(uuid,/^[a-f0-9-]{36}$/i);
        const nearby=async()=> (await api('alertas?lat=4.6&lng=-74.1')).alerts.find(row=>row.uuid===uuid);
        const item=await nearby();
        assert.equal(typeof item.db_id,'number');
        sync();
        const delivery=sql("SELECT COUNT(*), MIN(x.channel) FROM red_alert_deliveries x JOIN red_alerts a ON a.id=x.red_alert_id JOIN red_devices d ON d.id=x.red_device_id WHERE a.alert_uuid='"+uuid+"' AND d.device_uuid='"+serial+"'");
        assert.equal(delivery,"1\tpoll");
        execFileSync('php',['spark','sigra:alert-cancel',uuid,'Local integration test']);
        assert.equal(await nearby(),undefined);
        assert.equal(sql("SELECT COUNT(*) FROM sigra_alert_decisions WHERE candidate_id='alert:"+uuid+"' AND state='cancelled'"),'1');
        console.log('Synthetic sync, unique delivery via polling, numeric db_id, CLI cancel, retained decision OK');
    } finally {await api('desactivar',{});}
})().catch(e=>{console.error(e.message);process.exitCode=1});
