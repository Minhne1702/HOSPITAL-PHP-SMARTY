<?php
$text = isset($_GET['text']) ? trim($_GET['text']) : '';

if ($text === '') {
    http_response_code(400);
    exit('Missing text');
}

$url = 'https://translate.google.com/translate_tts?ie=UTF-8'
    . '&client=tw-ob'
    . '&tl=vi'
    . '&q=' . urlencode($text);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

$audio = curl_exec($ch);
curl_close($ch);

header('Content-Type: audio/mpeg');
echo $audio;
exit;
