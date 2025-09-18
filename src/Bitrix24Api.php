<?php
class Bitrix24Api
{
    private $path = 'https://b24-ifjs0z.bitrix24.ru/rest/1/vilie16ccfaqirvf/';
    private $firstNames = ['Иван', 'Пётр', 'Сергей', 'Алексей', 'Дмитрий', 'Михаил', 'Николай'];
    private $lastNames  = ['Иванов', 'Петров', 'Сидоров', 'Кузнецов', 'Смирнов', 'Попов', 'Васильев'];
    private $domains = ['example.com', 'mail.ru', 'test.org'];
    /**
     * Sends a request to the Bitrix24 API using the specified method and parameters.
     *
     * @param string $url The URL of the Bitrix24 API endpoint.
     * @param string $method The HTTP method to use for the request (GET, POST, etc).
     * @param array $params The parameters to pass to the request as a JSON object.
     * @return array The response from the Bitrix24 API endpoint as a JSON object.
     * @throws Exception If the request fails, an exception is thrown with the error message from curl_error.
     */
    function sendCurl($i, $url, $params = [])
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // в продакшн оставьте true

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $errors[] = ['index' => $i, 'error' => curl_error($ch)];
            curl_close($ch);
        }

        curl_close($ch);

        return json_decode($response, true);
    }

    /**
     * Returns a random element from the given array.
     * @param array $arr The array from which to select a random element.
     * @return mixed The randomly selected element.
     */
    private function randomElement($arr)
    {
        return $arr[array_rand($arr)];
    }
    /**
     * Generates a contact object with random data.
     * @param array $firstNames
     * @param array $lastNames
     * @return array
     */
    function generateContact($i, $firstNames, $lastNames)
    {
        $i = 0;
        $first = $this->randomElement($firstNames);
        $last = $this->randomElement($lastNames);
        $middle = chr(1040 + rand(0, 5)); // простая заглавная буква как отчество начальная (А..Ж)
        // телефон в формате +7 (9xx) xxx-xx-xx
        $phone = sprintf('+7 (9%02d) %03d-%02d-%02d', rand(0, 99), rand(0, 999), rand(0, 99), rand(0, 99));
        $email = mb_strtolower($first . '.' . $last . $i . '@' . $this->randomElement($this->domains));
        return [
            'NAME' => $first,
            'LAST_NAME' => $last,
            'SECOND_NAME' => $middle . '.',
            'PHONE' => [['VALUE' => $phone, 'VALUE_TYPE' => 'WORK']],
            'EMAIL' => [['VALUE' => $email, 'VALUE_TYPE' => 'WORK']],
            // Комментарий
            'COMMENTS' => "Автосозданный контакт #{$i}"
        ];
    }
    /**
     * Create contacts using the Bitrix24 API.
     * 
     * @return array|false Array of created contacts or false if an error occurs.
     */
    function createContact()
    {
        $url = $this->path . 'crm.contact.add.json';

        $response = [];
        for ($i = 1; $i <= 5; $i++) {
            $contact = $this->generateContact($i, $this->firstNames, $this->lastNames, $this->domains);
            $payload = json_encode(['fields' => $contact, 'params' => ['REGISTER_SONET_EVENT' => 'Y']]);
            $response[] = $this->sendCurl($i, $url, $payload);
        }

        if (!empty($response))
            return $response;
        return false;
    }

    function createLead($ids)
    {
        $url = $this->path . 'crm.deal.add.json';
        for ($i = 1; $i <= 15; $i++) {
            $randContact = array_rand($ids);
            $payload = json_encode([
                'fields' => [
                    'TITLE' => "Сделка №{$i}",
                    'STAGE_ID' => 'NEW',
                    'OPPORTUNITY' => rand(1000, 10000), // случайная сумма
                    'CURRENCY_ID' => 'RUB',
                    'CONTACT_ID' => $randContact,
                ]
            ]);
            $response[] = $this->sendCurl($i, $url, $payload);
        }
        if (!empty($response))
            return $response;
        return false;
    }
    function getContacts()
    {
        $url = $this->path . 'crm.contact.list';
        $start = 0;
        $items = [];
        do {
            $payload = json_encode([
                'start' => $start,
                'select' => ['ID', 'NAME', 'SECOND_NAME', 'LAST_NAME', 'PHONE', 'EMAIL']
            ]);
            $res = $this->sendCurl($i = 0, $url, $payload);
            if (!empty($res['result'])) {
                $i++;
                $items[] = $res['result'];
            } elseif (isset($res['next']))
                $start = isset($res['next']) ? $res['next'] : 0;
        } while (!empty($start));
        return $items;
    }
}
