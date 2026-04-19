<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}

use Bitrix\Main\Localization\Loc;

$arComponentDescription = [
	'NAME' => Loc::getMessage('SITE_VISIT_COMPONENT_NAME'),
	'DESCRIPTION' => Loc::getMessage('SITE_VISIT_COMPONENT_DESCR'),
	'PATH' => [
		'ID' => 'info',
        'NAME' => Loc::getMessage('SITE_VISIT_PATH_INFO_NAME'),
		'CHILD' => [
            'ID' => 'site-user-visit',
            'NAME' => Loc::getMessage('SITE_VISIT_COMPONENT_NAME'),
        ]
	],
];