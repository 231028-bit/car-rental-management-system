<?php
use Illuminate\Database\Capsule\Manager as Capsule;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/database.php';

// Reuse the open PDO connection for all model queries and transactions.
$capsule = new Capsule();
$capsule->addConnection($dbConfig);
$capsule->getConnection()->setPdo($pdo);
$capsule->setAsGlobal();
$capsule->bootEloquent();
