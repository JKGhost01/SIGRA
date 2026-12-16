<?php
if (PHP_SAPI!=='cli') exit(1);
$count=0;
foreach (['app','tests/Azyron'] as $path) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path)) as $file) {
        if ($file->getExtension()!=='php') continue;
        try { token_get_all(file_get_contents($file->getPathname()),TOKEN_PARSE); }
        catch (ParseError $e) {fwrite(STDERR,$file.': '.$e->getMessage());exit(1);}
        $count++;
    }
}
echo "$count PHP files parse OK\n";
