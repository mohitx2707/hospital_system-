<?php
require_once __DIR__ . '/../vendor/autoload.php';

use MongoDB\Driver\Manager;

function mongo(): Manager
{
    return new Manager("mongodb://127.0.0.1:27017");
}
