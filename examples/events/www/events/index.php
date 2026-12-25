<?php

declare(strict_types=1);

use App\Controller\EventController;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

/** @var CMain $APPLICATION */
$APPLICATION->SetTitle('События');
$APPLICATION->IncludeFile('/include/main_event.php');

$city = $_GET['city'] ?? null;
(new EventController(application: $APPLICATION))->list(city: is_string($city) ? $city : null);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
