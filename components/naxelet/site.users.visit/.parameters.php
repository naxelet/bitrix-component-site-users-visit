<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
use \Bitrix\Main\Loader;
use \Bitrix\Main\Context;
use \Bitrix\Main\Localization\Loc;

if (!Loader::includeModule('iblock')) {
	return;
}

$arComponentParameters = [
    'PARAMETERS' => [
        'LIMIT' => [
            'NAME' => Loc::getMessage('SITE_USERS_VISIT_LIMIT'),
            'TYPE' => 'STRING',
            'DEFAULT' => '30',
        ],
        'CACHE_TIME' => [],
    ]
];