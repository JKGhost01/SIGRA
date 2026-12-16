<?php
if (PHP_SAPI !== 'cli') exit(1);
chdir(dirname(__DIR__));
if (!is_file('.env') || !preg_match('/^SIGRA_LOCAL_FIXTURE = true$/m',file_get_contents('.env'))) exit(2);
do {
    $child=proc_open([PHP_BINARY,'spark','sigra:sync'],[], $pipes);
    if (!$child || proc_close($child)!==0) exit(3);
    if (in_array('--once',$argv,true)) break;
    sleep(60);
} while (true);
