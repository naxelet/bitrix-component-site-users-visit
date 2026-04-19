<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}

use \Bitrix\Main\Localization\Loc;

/**
 * Bitrix vars
 *
 * @var array $arParams
 * @var array $arResult
 * @var CBitrixComponentTemplate $this
 * @global CMain $APPLICATION
 * @global CUser $USER
 */
?>
<?php
if (
        !empty($arResult['ERRORS']) &&
        (is_array($arResult['ERRORS']) && count($arResult['ERRORS']) > 0)
) {
    foreach ($arResult['ERRORS'] as $error) {
        echo '<span style="color:red;">' . $error . '</span>';
    }
    return;
}
?>
<table class="site-users-visit" border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th><?= Loc::getMessage('SITE_USERS_VISIT_TITLE_IP')?></th>
            <th><?= Loc::getMessage('SITE_USERS_VISIT_TITLE_DATETIME')?></th>
            <th><?= Loc::getMessage('SITE_USERS_VISIT_TITLE_REFERER')?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($arResult['ITEMS'] as $visit): ?>
        <tr>
            <td><?= $visit['UF_IP'] ?></td>
            <td><?= $visit['UF_DATE'] ?></td>
            <td><?= $visit['UF_REFERER'] ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>