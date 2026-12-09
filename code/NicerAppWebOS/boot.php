<?php
declare(strict_types=1);
require_once (__DIR__.'/businessLogic/class.NicerAppWebOS.php');
require_once (__DIR__.'/businessLogic/class.errorHandler.php');
require_once (__DIR__.'/businessLogic/databases/multiBase-3.y.z/boot.php');
require_once (__DIR__.'/businessLogic/functions.php');

use NicerApp\WebOS;

$na = new WebOS([]);
global $na;
$na->init([]);
?>
