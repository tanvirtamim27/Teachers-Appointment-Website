<?php
$db=new PDO('sqlite:'.__DIR__.'/data/appointments.sqlite');
$cols=$db->query("PRAGMA table_info('users')")->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) echo $c['name']."\n";
