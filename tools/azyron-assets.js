'use strict';
const fs=require('node:fs');
const path=require('node:path');
for (const [pkg,entries] of Object.entries({
    leaflet:['leaflet.js','leaflet.css','images'],
    bootstrap:['css/bootstrap.min.css','js/bootstrap.bundle.min.js']
})) {
    const source=path.join(__dirname,'node_modules',pkg);
    const dest=path.join(__dirname,'../public/assets/azyron',pkg);
    fs.mkdirSync(dest,{recursive:true});
    for(const item of entries) fs.cpSync(path.join(source,'dist',item),path.join(dest,item),{recursive:true});
    fs.copyFileSync(path.join(source,'LICENSE'),path.join(dest,'LICENSE'));
}
