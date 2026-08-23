<?php
/*************************************************************************
Class Validate data input
----------------------------------------------------------------
DeraCMS 4.0 Project
Company: Derasoft Co., Ltd                                  
Last updated: 03/06/2025
Coder: Mai Minh
**************************************************************************/
class Validate{
	var $messages;
	function __construct() {
		global $amessages;
		$this->messages = is_array($amessages) ? $amessages : [];
	}

	function validUsername($value) {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!$value || strlen($value) < 4 || !preg_match("/^([a-z0-9_]+)$/",$value)) {
			$return['error'] = 1;
			$return['message'] = $this->messages['invalid_username'];
		}
		return $return;	# no error
	}
	
	function validStoreUsername($sCode, $value) {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!$value || strlen($sCode.'_'.$value) < 6 || !preg_match("/^([a-z0-9_]+)$/",$sCode.'_'.$value)) {
			$return['error'] = 1;
			$return['message'] = $this->messages['invalid_username'];
		}
		return $return;	# no error
	}

	function validPassword($value, $name = '') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!$value || strlen($value) < 6 || !preg_match("#[0-9]+#",$value) || !preg_match("#[a-z]+#", $value) || !preg_match("#\W+#", $value)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_password'];
		}
		return $return; # no error
	}
	function validTestPass($password,$confirm,$name='') {
		$return = array('value' => stripslashes($confirm), 'error' => 0,'message' =>'');
		if($password != $confirm) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalidCPass'];
		}
		return $return;	
	}	
	function validString($value,$name = '') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!$value) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_string'];
		}
		return $return;	
	}
    function validStringU($value,$name = '') {
		$return = array('value' => ($value), 'error' => 0,'message' =>'');
		if(!$value) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_string'];
		}
		return $return;	
	}
	function validEmail($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		$lengthPattern = "/^[^@]{1,64}@[^@]{1,255}$/";
		$syntaxPattern = "/^((([\w\+\-]+)(\.[\w\+\-]+)*)|(\"[^(\\|\")]{0,62}\"))@(([a-zA-Z0-9\-]+\.)+([a-zA-Z0-9]{2,})|\[?([1]?\d{1,2}|2[0-4]{1}\d{1}|25[0-5]{1})(\.([1]?\d{1,2}|2[0-4]{1}\d{1}|25[0-5]{1})){3}\]?)$/";
		if(!$value || preg_match($lengthPattern, $value) <= 0 || preg_match($syntaxPattern, $value) <= 0) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_email'];
		}
		return $return;
	}

	function pasteString($value,$name = '') {
		return array('value' => stripslashes($value), 'error' => 0,'message' =>'');
	}
	
	/* Old function
	function validDomain($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		$regexp = '/^([a-z0-9][a-z0-9\-]+[a-z0-9]\.)+[a-z]{2,4}$/i';
		if ($value && false == preg_match($regexp, $value)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'')."Domain invalid";
		}
		return $return;
	}*/
	
	function validDomain($domain_name)
	{
		return (preg_match("/^(\*\.)?([a-z\d](-*[a-z\d])*)(\.([a-z\d](-*[a-z\d])*))*$/i", $domain_name,$matches) //valid chars check
				&& preg_match("/^.{1,253}$/", $domain_name) //overall length check
				&& preg_match("/^[^\.]{1,63}(\.[^\.]{1,63})*$/", $domain_name)   ); //length of each label
	}

	function validNumber($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if($value == '' || !is_numeric($value)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_number'];
		}
		return $return;
	}
	function validPlusNumber($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if($value == '' || !is_numeric($value) || $value<0) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_number'];
		}
		return $return;
	}

	function validPrice($value,$name='',$allow_zero = 0) {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		$value = str_replace(',','',$value);
		if($value == '' || !is_numeric($value) || (($allow_zero>0 && $value < 0) || ($allow_zero==0 && $value <= 0))) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_number'];
		}
		return $return;
	}

	function validMarketPrice($value,$price,$name='',$allow_zero = 0) {
		if(!$value) $value = 0;
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		$value = str_replace(',','',$value);
		$price = str_replace(',','',$price);
		if($value == '' || !is_numeric($value) || (($allow_zero>0 && $value < 0) || ($allow_zero==0 && $value <= 0) || $value<=$price)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_number'];
			if($value<=$price) $return['message'] = ($name?$name.' - ':'').$this->messages['invalid_market_price'];
		}
		return $return;
	}
	
	function validInteger($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if($value == '' || !is_numeric($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_integer'];
		}
		return $return;
	}
	
	function validPlusInteger($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if($value == '' || !is_numeric($value) || !is_int((int)$value) || (int)$value <=0) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_integer'];
		}
		return $return;
	}

	function validUrl($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		$domain = "(http(s?):\/\/|ftp:\/\/)*([[:alpha:]][-[:alnum:]]*[[:alnum:]])(\.[[:alpha:]][-[:alnum:]]*[[:alpha:]])+";
		$dir = "(/[[:alpha:]][-[:alnum:]]*[[:alnum:]])*";
		$trailingslash  = "(\/?)";
		$page = "(/[[:alpha:]][-[:alnum:]]*\.[[:alpha:]]{3,5})?";
		$getstring = "(\?([[:alnum:]][-_%[:alnum:]]*=[-_%[:alnum:]]+)(&([[:alnum:]][-_%[:alnum:]]*=[-_%[:alnum:]]+))*)?";
		$pattern = "^".$domain.$dir.$trailingslash.$page.$getstring."$";
		$check = preg_match("/$pattern/i", $value);
		if(!$check) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_url'];
		}
		return $return;		
	}

	function validDateTime($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		$valid = 0;
		if (preg_match("/^(\d{4})-(\d{2})-(\d{2}) ([01][0-9]|2[0-3]):([0-5][0-9]):([0-5][0-9])$/", $value, $matches)) { 
			if (checkdate($matches[2], $matches[3], $matches[1])) $valid = 1;
		}
		if(!$valid) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_datetime'];
		}
		return $return;
	}
	
	function validSubdomain($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!$value || !preg_match("/^([a-z0-9_]+)$/",$value)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_subdomain'];
		}
		return $return;
	}
	
	function validSlug($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!$value || !preg_match("/^([a-z0-9_-]+)$/",$value)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_slug'];
		}
		return $return;
	}
	
	function validCode($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!isset($_SESSION['rand_code']) || $value != strtolower($_SESSION['rand_code'])) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').$this->messages['notValidCodeSecurity'];
		}
		return $return;
	}
	function validTime($value,$key,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(date("Y-m-d",strtotime($value))>date()) $return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		else{
			if(date("Y-m-d",strtotime($value))==date()) {
				if ((strtotime($value) - time()) < strtotime($key)) { // current time is greater than 05/15/2010 4:00PM } 
					$return['error'] = 1;
					$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_datetime'];
					echo 'kem';
				}
			}else{
				$return['error'] = 1;
				$return['message'] = ($name?$name.' - ':'').$this->messages['invalid_datetime'];
				echo 'co';
			}
		}
		return $return;
	}

	// CLINIC
	function validClinicPhone($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!$value || !preg_match('/^0[0-9]{9}$/', $value)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').'Số điện thoại không hợp lệ.';
		}
		return $return;
	}

	// CLINIC
	function validClinicDate($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		$valid = 0;
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches)) {
			if (checkdate($matches[2], $matches[3], $matches[1])) $valid = 1;
		}
		if(!$valid) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').'Ngày không hợp lệ.';
		}
		return $return;
	}

	// CLINIC
	function validClinicOtp($value,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!$value || !preg_match('/^[0-9]{6}$/', $value)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').'Mã OTP không hợp lệ.';
		}
		return $return;
	}

	// CLINIC
	function validClinicEnum($value,$allowed,$name='') {
		$return = array('value' => stripslashes($value), 'error' => 0,'message' =>'');
		if(!in_array((string)$value, $allowed, true)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').'Giá trị không hợp lệ.';
		}
		return $return;
	}

	// CLINIC
	function validClinicGender($value,$name='') {
		return $this->validClinicEnum($value, array('male', 'female', 'other'), $name);
	}

	// CLINIC
	function validClinicRole($value,$name='') {
		return $this->validClinicEnum($value, array('patient', 'doctor', 'admin', 'receptionist', 'cashier', 'pharmacist'), $name);
	}

	// CLINIC
	function validClinicStatusFilter($value,$name='') {
		return $this->validClinicEnum($value, array('active', 'inactive', 'all'), $name);
	}

	// CLINIC
	function validClinicPaymentMethod($value,$name='') {
		return $this->validClinicEnum($value, array('cash', 'transfer', 'qr'), $name);
	}

	// CLINIC
	function validClinicAppointmentType($value,$name='') {
		return $this->validClinicEnum($value, array('offline', 'online'), $name);
	}

	// CLINIC
	function validClinicQueueStatus($value,$name='') {
		return $this->validClinicEnum($value, array('waiting', 'in_progress', 'done'), $name);
	}

	// CLINIC
	function validClinicApprovalAction($value,$name='') {
		return $this->validClinicEnum($value, array('approve', 'approve_special', 'reject', 'reject_special'), $name);
	}

	// CLINIC
	function validClinicMapLayer($value,$name='') {
		return $this->validClinicEnum($value, array('layer1', 'layer2', 'layer3'), $name);
	}

	// CLINIC
	function validClinicPercent($value,$name='') {
		$return = $this->validNumber($value,$name);
		if(!$return['error'] && ($value < 0 || $value > 100)) {
			$return['error'] = 1;
			$return['message'] = ($name?$name.' - ':'').'Tỉ lệ không hợp lệ.';
		}
		return $return;
	}

		// CLINIC
	function validClinicRequired($value, $name = '') {
		$value = trim((string)$value);
		$return = array('value' => stripslashes($value), 'error' => 0, 'message' => '');

		if ($value === '') {
			$return['error'] = 1;
			$return['message'] = ($name ? $name . ' - ' : '') . 'Không được để trống.';
		}

		return $return;
	}

	// CLINIC
	function validClinicRequiredFields($data, $fields, $message = '') {
		$return = array('value' => '', 'error' => 0, 'message' => '', 'field' => '');

		foreach ($fields as $field => $label) {
			$value = isset($data[$field]) ? trim((string)$data[$field]) : '';

			if ($value === '') {
				$return['error'] = 1;
				$return['field'] = $field;
				$return['message'] = $message !== '' ? $message : $label . ' không được để trống.';
				return $return;
			}
		}

		return $return;
	}

	// CLINIC
	function validClinicPasswordSimple($value, $name = '', $minLength = 8) {
		$value = trim((string)$value);
		$return = array('value' => stripslashes($value), 'error' => 0, 'message' => '');

		if ($value === '') {
			$return['error'] = 1;
			$return['message'] = ($name ? $name . ' - ' : '') . 'Mật khẩu không được để trống.';
			return $return;
		}

		if (strlen($value) < (int)$minLength) {
			$return['error'] = 1;
			$return['message'] = ($name ? $name . ' - ' : '') . 'Mật khẩu phải có ít nhất ' . (int)$minLength . ' ký tự.';
		}

		return $return;
	}

	// CLINIC
	function validClinicConfirmPassword($password, $confirm, $name = '') {
		$return = array('value' => stripslashes((string)$confirm), 'error' => 0, 'message' => '');

		if ((string)$password !== (string)$confirm) {
			$return['error'] = 1;
			$return['message'] = ($name ? $name . ' - ' : '') . 'Mật khẩu xác nhận không khớp.';
		}

		return $return;
	}

	// CLINIC
	function validClinicOptionalDate($value, $name = '') {
		$value = trim((string)$value);

		if ($value === '') {
			return array('value' => '', 'error' => 0, 'message' => '');
		}

		return $this->validClinicDate($value, $name);
	}

	// CLINIC
	function validClinicOptionalEmail($value, $name = '') {
		$value = trim((string)$value);

		if ($value === '') {
			return array('value' => '', 'error' => 0, 'message' => '');
		}

		return $this->validEmail($value, $name);
	}

	// CLINIC
	function validClinicOptionalPhone($value, $name = '') {
		$value = trim((string)$value);

		if ($value === '') {
			return array('value' => '', 'error' => 0, 'message' => '');
		}

		return $this->validClinicPhone($value, $name);
	}

	// CLINIC
	function validClinicCccd($value, $name = '', $required = false) {
		$value = trim((string)$value);
		$return = array('value' => stripslashes($value), 'error' => 0, 'message' => '');

		if ($value === '' && !$required) {
			return $return;
		}

		if ($value === '' || !preg_match('/^([0-9]{9}|[0-9]{12})$/', $value)) {
			$return['error'] = 1;
			$return['message'] = ($name ? $name . ' - ' : '') . 'CCCD/CMND không hợp lệ.';
		}

		return $return;
	}

	// CLINIC
	function validClinicBhytCode($value, $name = '', $required = false) {
		$value = strtoupper(trim((string)$value));
		$return = array('value' => stripslashes($value), 'error' => 0, 'message' => '');

		if ($value === '' && !$required) {
			return $return;
		}

		if ($value === '' || !preg_match('/^[A-Z0-9]{10,15}$/', $value)) {
			$return['error'] = 1;
			$return['message'] = ($name ? $name . ' - ' : '') . 'Mã BHYT không hợp lệ.';
		}

		return $return;
	}

	// CLINIC
	function validClinicPositiveId($value, $name = '') {
		$value = (int)$value;
		$return = array('value' => $value, 'error' => 0, 'message' => '');

		if ($value <= 0) {
			$return['error'] = 1;
			$return['message'] = ($name ? $name . ' - ' : '') . 'ID không hợp lệ.';
		}

		return $return;
	}

	// CLINIC
	function validClinicImageFile($file, $name = 'Ảnh', $maxSize = 2097152) {
		$return = array('value' => '', 'error' => 0, 'message' => '');

		if (empty($file['name'])) {
			$return['error'] = 1;
			$return['message'] = $name . ' không được để trống.';
			return $return;
		}

		$allowedMime = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp');
		$tmpPath = isset($file['tmp_name']) ? $file['tmp_name'] : '';
		$imgInfo = $tmpPath !== '' ? @getimagesize($tmpPath) : false;
		$type = isset($file['type']) ? $file['type'] : '';
		$size = isset($file['size']) ? (int)$file['size'] : 0;

		if (!$imgInfo || !in_array($type, $allowedMime, true)) {
			$return['error'] = 1;
			$return['message'] = 'Chỉ chấp nhận file ảnh hợp lệ (JPG, PNG, GIF, WEBP).';
			return $return;
		}

		if ($size > (int)$maxSize) {
			$return['error'] = 1;
			$return['message'] = $name . ' không được vượt quá 2MB.';
		}

		return $return;
	}
}

// CLINIC

?>


