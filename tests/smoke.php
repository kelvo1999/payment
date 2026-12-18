<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
$checks=[
    'PHP version >= 8.1'=>version_compare(PHP_VERSION,'8.1.0','>='),
    'PDO MySQL available'=>extension_loaded('pdo_mysql'),
    'cURL available'=>extension_loaded('curl'),
    'OpenSSL available'=>extension_loaded('openssl'),
    'APP_SECRET configured'=>strlen((string)app_config('APP_SECRET'))>=32,
    'KES_PER_USD positive'=>(float)app_config('KES_PER_USD','0')>0,
];
$failed=false;
foreach($checks as $label=>$ok){echo ($ok?'[PASS] ':'[FAIL] ').$label.PHP_EOL;if(!$ok)$failed=true;}
exit($failed?1:0);
