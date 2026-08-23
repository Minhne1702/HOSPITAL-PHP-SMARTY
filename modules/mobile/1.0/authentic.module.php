<?php
header('Content-type: application/json');
/*************************************************************************
Estore category module
----------------------------------------------------------------
DeraCMS 3.0 Project
Company: Derasoft Co., Ltd                                  
Email: info@derasoft.com                                  
**************************************************************************/

include_once(ROOT_PATH . 'classes/dao/estore_customer.class.php');
include_once(ROOT_PATH.'languages/admin/'.DEFAULT_ADMIN_LANGUAGE.'.php');
$customers = new EstoreCustomer(1);
$email     = trim($request->element("email"));
$password  = trim($request->element("password"));
$username  = trim($request->element("username"));
$token     = trim($request->element("token"));
$userId    = $customers->authenticateUser($username, $password);

if ($userId !== -1 && $userId !== null && $userId !== 0) {
    $customerInfo = $customers->getObject($userId);
    $data         = get_object_vars($customerInfo);

    if($customerInfo->getProperty('custom_exchange_device')){
        $arrayCustomExchanageDevice =  $customerInfo->getProperty('custom_exchange_device');
        foreach($customerInfo->getProperty('custom_exchange_device') as $value){
            if($value == "1"){
                $data['exchange_device_mtk'] = true;
            }
        
        }
        // $arrayCustomExchanageDevice.foreach(($value){
        //     var_dump($value);
        // });
    }

    unset($data["password"]);
    unset($data["properties"]);
    $data["userId"] = $data["id"];
    if ($token) {
        $properties          = $customerInfo->getProperties();
        $properties['token'] = $token;
        $customers->updateData(array(
            'properties' => serialize($properties)
        ), $customerInfo->getId());
    }
    exit(json_encode(array(
        "error" => 0,
        "data" => $data
    )));
} else if ($userId == -1) {
    exit(json_encode(array(
        "error" => 1,
        "code" => "-1",
        "message" => $amessages['account_activated']
    )));
} else {
    exit(json_encode(array(
        "error" => 1,
        "code" => "-1",
        "message" => $amessages['invalid_user_password']
    )));
}

?>