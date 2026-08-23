<?php
header('Content-Type: application/json; charset=utf-8');

include_once(ROOT_PATH . 'languages/vn.php');
include_once(ROOT_PATH . 'modules/helper/apifunction.php');

$diseaseId = (int)$request->element('disease_id');
$result = clinicApiGetExaminationSuggest($diseaseId);

exit(json_encode(array(
    'error' => $result['success'] ? 0 : 1,
    'message' => $result['message'],
    'data' => isset($result['data']) ? $result['data'] : array()
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
