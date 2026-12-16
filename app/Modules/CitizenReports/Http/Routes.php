<?php
$routes->match(['GET','POST'],'sismos/create','CitizenReports::create/report',['filter'=>['csrf','reportguard']]);
