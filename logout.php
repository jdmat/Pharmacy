<?php
require 'config.php';
if (user()) log_activity('Logged out');
$_SESSION = [];
session_destroy();
go('index.php');
