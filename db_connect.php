<?php

declare(strict_types=1);

define("DB_SERVER", "127.0.0.1");
define("DB_PORT", 3307);
define("DB_USERNAME", "root");
define("DB_PASSWORD", "");
define("DB_NAME", "it_inventory_management_system");

date_default_timezone_set("America/Vancouver");



$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);

if ($mysqli->connect_error){
    die("Connection failed: ".$conn->connect_error);

}

?>