<?php

declare(strict_types=1);

use App\AppBuilder;
use App\Config;
use App\Database;
use App\Ml\HttpMlClient;

require dirname(__DIR__) . '/vendor/autoload.php';

$config = Config::fromEnv();
$app = AppBuilder::create($config, Database::connect($config->dbPath), new HttpMlClient($config->mlServiceUrl));
$app->run();
