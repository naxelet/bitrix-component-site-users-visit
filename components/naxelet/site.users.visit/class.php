<?php 

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}

use \Bitrix\Main\Localization\Loc;
use \Bitrix\Main\Application;
use \Bitrix\Main\Context;
use \Bitrix\Main\Diag\Debug;
use \Bitrix\Main\Loader;
use \Bitrix\Main\Web\Uri;
use \Bitrix\Main\Type\DateTime;
use \Bitrix\Main\Errorable;
use \Bitrix\Main\SystemException;
use \Bitrix\Main\ErrorCollection;
use \Bitrix\Main\Error;
use Bitrix\Highloadblock\HighloadBlockTable;

Loc::loadMessages(__FILE__);


class ProjectsList extends CBitrixComponent implements Errorable
{
    const HL_BLOCK_TABLE = 'site_users_visit';

	protected $request = null;
	protected $context_server = null;
	protected $hlb = null;
	protected $hlb_class = null;
    protected ?ErrorCollection $errorCollection = null;

    /**
     * Подготовка параметров компонента
     * @param $arParams
     * @return mixed
     */
    public function onPrepareComponentParams($arParams): array
    {
        $this->errorCollection = new ErrorCollection();
        $arParams['LIMIT'] = htmlspecialcharsbx((int)$arParams['LIMIT']) ?? 30;
        if ($arParams['LIMIT'] < 0) {
            $arParams['LIMIT'] = 30;
        }
        return $arParams;
    }

    public function initModule(): void
    {
        if (!Loader::includeModule('highloadblock')) {
            throw new SystemException(
                Loc::getMessage('HIGHLOADBLOCK_MODULE_NOT_INSTALLED')
            );
        }
    	$this->request = Context::getCurrent()->getRequest();
        $this->context_server = Application::getInstance()->getContext()->getServer();
        $this->hlb = $this->getHighloadBlock();
        
        if (!$this->hlb) {
            throw new SystemException(
                Loc::getMessage('SITE_USERS_VISIT_EMPTY_JOURNAL')
            );
        }
        
        $this->hlb_class = HighloadBlockTable::compileEntity($this->hlb)->getDataClass();

        if (!$this->hlb_class) {
            throw new SystemException(
                Loc::getMessage('SITE_USERS_VISIT_EMPTY_JOURNAL_CLASS')
            );
        }
    }

    private function checkError()
    {
        if (
            !is_array($this->arResult['ITEMS']) || (is_array($this->arResult['ITEMS']) && count($this->arResult['ITEMS']) === 0)
        ) {
            $this->errorCollection->setError(
                new Error(Loc::getMessage('SITE_USERS_VISIT_EMPTY_JOURNAL_LIST'), 'NOT_SITE_VISITS')
            );
        }
    }

    public function getErrors() 
    {
        return $this->errorCollection->toArray();
    }

    public function getErrorByCode($code) 
    {
        return $this->errorCollection->getErrorByCode($code);
    }



    private function getElements(): array
    {
        $items = [];
        
        $limit = (int)($this->arParams['LIMIT']);

        $elements = $this->hlb_class::getList([
            'select' => ['ID', 'UF_IP', 'UF_URL', 'UF_DATE', 'UF_REFERER'],
            'order' => ['UF_DATE' => 'DESC'],
            'limit' => $limit,
            'cache' => [
                'ttl' => $this->arParams['CACHE_TIME'],
            ],
        ])->fetchAll();

        foreach ($elements as $element) {
            $element['UF_DATE'] = $element['UF_DATE'] instanceof DateTime ? $element['UF_DATE']->toString() : $element['UF_DATE'];
            $items[] = $element;
        }
        return $items;
    }

    /**
     * Возвращает HL-блок журнала посещений, если он существует
     * @return array|null
     */
    private function getHighloadBlock()
    {
        $hlb = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => static::HL_BLOCK_TABLE],
            'limit' => 1
        ])->fetch();
        return $hlb ?: null;
    }

    private function initResult(): void
    {
        $this->arResult['ERRORS'] = $this->getErrors();
        $this->arResult['ITEMS'] = $this->getElements();
    }

    public function executeComponent()
    {
        if ($this->startResultCache())
        {
            try
		    {
                //$this->abortResultCache();
                $this->arParams = array_merge($this->arParams, $this->onPrepareComponentParams($this->arParams));
                $this->initModule();
                $this->initResult();
                $this->checkError();
                $this->includeComponentTemplate();
            } 
            catch (SystemException $exception) {
                ShowError($exception->getMessage());
            }
            catch (\Exception $exception)
            {
                ShowError($exception->getMessage());
            }
        }
    }
}