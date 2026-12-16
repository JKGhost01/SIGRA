const fs=require('node:fs'),assert=require('node:assert/strict');
const key=fs.readFileSync('.env','utf8').match(/^APP_API_TOKEN = (\w+)/m)[1];
function shape(value) {
    if (Array.isArray(value)) return value.length ? [shape(value[0])] : [];
    if (value===null) return 'null';
    if (typeof value==='object') return Object.fromEntries(Object.entries(value).map(([k,v])=>[k,shape(v)]));
    return typeof value;
}
async function request(port,path,authorized) {
    const r=await fetch('http://127.0.0.1:'+port+'/'+path,{headers:authorized?{Authorization:'Bearer '+key}:{}});
    const text=(await r.text()).replaceAll('127.0.0.1:'+port,'127.0.0.1');
    const body=JSON.parse(text);
    return {status:r.status,type:r.headers.get('content-type'),version:r.headers.get('x-api-version'),body};
}
(async()=>{
    for(const prefix of ['api/','api/v1/']) for(const route of ['red/config','red/health','sismos/recent','sismos/detalle/SGC-LOCAL-TEST','sismos/detalle/absent','sismos/recent?lat=200&lng=4','sismos/ultimo','sismos/alertas']){
        const path=prefix+route;
        const [before,after]=await Promise.all([18742,18741].map(p=>request(p,path,true)));
        assert(before.status<500);
        assert.deepEqual({...after,body:shape(after.body)},{...before,body:shape(before.body)},path);
        if(route.endsWith('SGC-LOCAL-TEST')) {
            assert.equal(before.status,200);
            assert.deepEqual(after.body.event,before.body.event);
        }
        console.log('match',path,after.status);
    }
})().catch(e=>{console.error(e.message.slice(0,600));process.exitCode=1});
