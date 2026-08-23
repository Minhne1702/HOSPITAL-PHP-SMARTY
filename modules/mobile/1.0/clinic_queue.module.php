<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$date = trim($request->element("date"));
$clinicId = (int)$request->element('clinic_id');

$result = clinicApiGetQueue($date, $clinicId);

exit(json_encode(array(
    'error' => 0,
    'message' => 'OK',
    'data' => $result['data']
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
