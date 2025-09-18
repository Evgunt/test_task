<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS, GET");
header("Content-type: application/json");
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'src/Bitrix24Api.php';
require_once 'src/functions.php';
try {
    $Bitrix24Api = new Bitrix24Api();
    $contacts = $Bitrix24Api->createContact();
    $ids = [];
    if (!empty($contacts)) {
        foreach ($contacts as $contact) {
            $ids[] = $contact['result'];
        }
        $leads = $Bitrix24Api->createLead($ids);
        $contacts_json = json_encode($Bitrix24Api->getContacts(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else
        throw new Exception('Error contacts data', 400);

    echo $contacts_json;
} catch (Exception $ex) {
    http_response_code($ex->getCode());
    echo json_encode([
        'message' => $ex->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    Write('main_errors', 'Ошибка: ' . $ex->getMessage() . PHP_EOL . 'Код ошибки:' . $ex->getCode());
}
