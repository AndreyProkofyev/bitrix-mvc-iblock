<?php

declare(strict_types=1);

use App\Controller\EventController;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

/** @var CMain $APPLICATION */
$code = $_GET['code'] ?? null;
(new EventController(application: $APPLICATION))->detail(code: is_string($code) ? $code : '');

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
