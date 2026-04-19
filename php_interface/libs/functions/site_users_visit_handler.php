<?php

use \Bitrix\Main\Loader;
use \Bitrix\Main\EventManager;
use \Bitrix\Main\Web\Uri;
use \Bitrix\Main\Type\DateTime;
use \Bitrix\Highloadblock\HighloadBlockTable;
use \Bitrix\Main\Application;
use \Bitrix\Main\SystemException;
use \Bitrix\Main\Diag\FileLogger;

// Регистрируем обработчик OnPageStart
EventManager::getInstance()->addEventHandler(
    'main',
    'OnPageStart',
    'SiteUsersVisitHandler::onPageStart'
);

class SiteUsersVisitHandler
{
    const HL_BLOCK_NAME = 'SiteUsersVisit';
    const HL_BLOCK_TABLE = 'site_users_visit';
    const EXCLUDED_PATH = ['/bitrix/', '/upload/', '/local/'];

    public static function onPageStart()
    {
        if (Application::getInstance()
                ->getContext()
                ->getRequest()
                ->isAdminSection()
        ) {
            return;
        }

        foreach (static::EXCLUDED_PATH as $path) {
            if (
                str_starts_with(
                    Application::getInstance()
                        ->getContext()
                        ->getRequest()
                        ->getRequestUri(),
                    $path)
            ) {
                return;
            }
        }

        if (!Loader::includeModule('highloadblock')) {
            return;
        }

        $log_module_dir = $_SERVER['DOCUMENT_ROOT'] . '/upload/logs/';
        $log_path = $log_module_dir . 'import_' . date('Y-m-d') . '.log';
        $logger = new FileLogger($log_path);

        try {

            // Получаем или создаём Highload-блок
            $hlb_class = static::getOrCreateHighloadBlock();
            if (!$hlb_class) {
                return;
            }

            // ToDo::перенести получение в отдельную функцию
            $referer = Application::getInstance()
                ->getContext()
                ->getServer()
                ->get('HTTP_REFERER') ?? '';
            $ip = static::getRealIp();
            
            // получаем текущий URI
            $current_url = Application::getInstance()
                ->getContext()
                ->getRequest()
                ->getRequestUri(); 
            $uri_path = (new Uri($current_url))
                ->getPath(); // получаем только url страницы
            $current_date = (new DateTime('', 'd.m.Y H:i:s'))
                ->format('d.m.Y H:i:s');

            $hlb_class::add([
                'UF_IP' => $ip,
                'UF_URL' => $uri_path,
                'UF_DATE' => $current_date,
                'UF_REFERER' => $referer,
            ]);
        } 
        catch (SystemException $exception) {
            $logger->error("Ошибка при сборе статистики: {error}", [
                'error' => $exception->getMessage(),
            ]);
        }
        catch (\Exception $exception) {
            $logger->error("Ошибка: {error}", [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Возвращает сlass HL-блока, при необходимости создаёт блок
     */
    private static function getOrCreateHighloadBlock()
    {
        // ищем существующий HL-блок в БД
        $hlb = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => static::HL_BLOCK_TABLE],
            'limit'  => 1
        ])->fetch();
        
        if (!$hlb) {
            $hlb = static::createSiteUsersVisitHighloadBlock();
            static::addIndexToSiteUsersVisit();
        }
        
        $entity = HighloadBlockTable::compileEntity($hlb);
        return $entity->getDataClass();
    }

    /**
     * Создает Highload-блок для журнала посещений
     */
    private static function createSiteUsersVisitHighloadBlock()
    {
        // Создаём HL-блок
        $result = HighloadBlockTable::add([
            'NAME' => static::HL_BLOCK_NAME,
            'TABLE_NAME' => static::HL_BLOCK_TABLE,
        ]);
        if (!$result->isSuccess()) {
            throw new SystemException(
                'Ошибка создания HL-блока ' . 
                static::HL_BLOCK_NAME . ': ' . 
                implode(', ', $result->getErrorMessages())
            );
        }
        $hlb_id = $result->getId();
        
        // Добавляем пользовательские поля
        static::addFieldsToHighloadBlock($hlb_id);
        
        // Возвращаем данные созданного блока
        $hlb = HighloadBlockTable::getById($hlb_id)->fetch();
        if (!$hlb) {
            throw new SystemException('Не удалось получить данные созданного HL-блока');
        }
        return $hlb;
    }

    
    /**
     * Добавляет необходимые поля в HL-блок SiteUsersVisit
     * @param int $hlb_id
     * @throws SystemException
     */
    private static function addFieldsToHighloadBlock(int $hlb_id)
    {
        $user_field_entity = new \CUserTypeEntity();
        
        $fields = [
            [
                'FIELD_NAME' => 'UF_IP',
                'USER_TYPE_ID' => 'string',
                'XML_ID' => 'UF_IP',
                'SORT' => 100,
                'MULTIPLE' => 'N',
                'MANDATORY' => 'Y',
                'EDIT_FORM_LABEL' => ['ru' => 'IP', 'en' => 'IP'],
            ],
            [
                'FIELD_NAME' => 'UF_URL',
                'USER_TYPE_ID' => 'string',
                'XML_ID' => 'UF_URL',
                'SORT' => 200,
                'MULTIPLE' => 'N',
                'MANDATORY' => 'Y',
                'EDIT_FORM_LABEL' => ['ru' => 'URL', 'en' => 'URL'],
            ],
            [
                'FIELD_NAME' => 'UF_DATE',
                'USER_TYPE_ID' => 'datetime',
                'XML_ID' => 'UF_DATE',
                'SORT' => 300,
                'MULTIPLE' => 'N',
                'MANDATORY' => 'Y',
                'EDIT_FORM_LABEL' => ['ru' => 'Дата и время посещения', 'en' => 'Date and time visit'],
            ],
            [
                'FIELD_NAME' => 'UF_REFERER',
                'USER_TYPE_ID' => 'string',
                'XML_ID' => 'UF_REFERER',
                'SORT' => 400,
                'MULTIPLE' => 'N',
                'MANDATORY' => 'N',
                'EDIT_FORM_LABEL' => ['ru' => 'Referer', 'en' => 'Referer'],
            ],
        ];
        
        foreach ($fields as $field) {
            $field['ENTITY_ID'] = 'HLBLOCK_' . $hlb_id;
            $exists = $user_field_entity->GetList([], [
                'ENTITY_ID' => $field['ENTITY_ID'],
                'FIELD_NAME' => $field['FIELD_NAME']
            ])->Fetch();
            if (!$exists) {
                $add_result = $user_field_entity->Add($field);
                if (!$add_result) {
                    throw new SystemException("Ошибка создания поля {$field['FIELD_NAME']} в HL-блоке");
                }
            }
            unset($add_result);
        }
    }

    private static function addIndexToSiteUsersVisit()
    {
        $connection = Application::getConnection();
        $indexName = 'ix_site_user_visit_date';
        
        $sql = "SHOW INDEX FROM {static::HL_BLOCK_TABLE} WHERE Key_name = '{$indexName}'";
        $indexExists = $connection->query($sql)->fetch();
        if (!$indexExists) {
            try {
                $connection->query("ALTER TABLE {static::HL_BLOCK_TABLE} ADD INDEX {$indexName} (UF_DATE)");
            } catch (\Exception $exception) {
                throw new SystemException("Ошибка добавления индекса: " . $exception->getMessage());
            }
        }
    }
    
    /**
     * Определяет реальный IP клиента
     */
    private static function getRealIp()
    {
        $ip = Application::getInstance()
            ->getContext()
            ->getServer()
            ->get('REMOTE_ADDR') ?? '';
        $ip_forwarded = Application::getInstance()
            ->getContext()
            ->getServer()
            ->get('HTTP_X_FORWARDED_FOR') ?? '';
        $client_ip = Application::getInstance()
            ->getContext()
            ->getServer()
            ->get('HTTP_CLIENT_IP') ?? '';

        if (!empty($ip_forwarded)) {
            $ips = explode(',', $ip_forwarded);
            $ip = trim($ips[0]);
        } elseif (!empty($client_ip)) {
            $ip = $client_ip;
        }
        return $ip;
    }
}