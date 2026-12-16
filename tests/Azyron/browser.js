const { chromium }=require('../../tools/node_modules/playwright-core');
const assert=require('node:assert/strict');
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.CHROME_PATH,headless:true});
    try {
        const page=await browser.newPage({serviceWorkers:'block'});
        const errors=[];
        page.on('pageerror',e=>errors.push(e.message));
        await page.route('**/*', route=>new URL(route.request().url()).origin==='http://127.0.0.1:18743'?route.continue():route.abort());
        await page.goto('http://127.0.0.1:18743/sismos?map=leaflet');
        await page.waitForSelector('.leaflet-container',{timeout:8000});
        const state=await page.evaluate(()=>({version:L.version,markers:estadoMapaListado.capaSismos.getLayers().length}));
        assert.equal(state.version,'1.9.4');
        assert(state.markers>0);
        assert.deepEqual(errors,[]);
        console.log('Local map and markers OK',state);
    } finally {await browser.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1});
