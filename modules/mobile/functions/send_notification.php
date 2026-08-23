<?php

function funcSendNotification($title, $deviceToken, $data = array())
{
    if (!function_exists('accessToken')) {
        include_once ROOT_PATH . 'includes/admin/functions.inc.php';
    }

    $accessToken = accessToken();

    if (!$accessToken) {
        return array(
            'error' => 1,
            'message' => 'Không lấy được Access Token'
        );
    }

    $deviceToken = trim(str_replace(' ', '', $deviceToken));

    $body = array(
        "message" => array(
            "token" => $deviceToken,
            "notification" => array(
                "title" => $title
            ),
            "data" => $data
        )
    );

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => LINK_FCM_FIREBASE,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        )
    ));

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);

    curl_close($curl);

    return array(
        'error' => $httpCode == 200 ? 0 : 1,
        'http_code' => $httpCode,
        'curl_error' => $curlError,
        'device_token_length' => strlen($deviceToken),
        'response' => json_decode($response, true)
    );
}