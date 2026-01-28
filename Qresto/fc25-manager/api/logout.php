<?php
require_once __DIR__ . '/../config/bootstrap.php';

use FC25Manager\Auth\UserService;

$userService = new UserService();
$userService->logout();

header('Location: ../index.php');
exit;