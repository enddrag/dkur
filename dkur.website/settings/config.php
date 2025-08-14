<?php
session_start();
$bd_host = "localhost";
$bd_login = "u2587439_dkur";
$bd_password = "XeUzTNDC41HtDvglGOH1";
$bd_name = "u2587439_dkur";

$sql = new mysqli($bd_host, $bd_login, $bd_password, $bd_name);

if($sql->connect_errno)echo "Ошибка подключения бд: ",$sql->connect_error;
$sql->query("SET NAMES 'utf8'");

//длительность жизни паролей
$timeline_personal_RSA = 11;
$timeline_personal_AES = 13;
$timeline_relation_u2u = 19;
$timeline_admin_RSA = 17;


/*------------------------Шифраторы--------------------------*/
	function generateRSAKeys() {
	    //конфигурация для генерации ключей RSA
	    $privateKeyResource = openssl_pkey_new([
	        "private_key_bits" => 2048,
	        "private_key_type" => OPENSSL_KEYTYPE_RSA,
	    ]);
	    //получаем закрытый ключ
	    openssl_pkey_export($privateKeyResource, $privateKey);
	    //получаем открытый ключ
	    $publicKey = openssl_pkey_get_details($privateKeyResource)["key"];
	    //возвращаем результаты
	    return [
	        'public' => $publicKey,
	        'private' => $privateKey
	    ];
	}
	function RSAencrypt($code, $publicKey) {
	    openssl_public_encrypt($code, $RSAresult, $publicKey);
	    return base64_encode($RSAresult); // Кодируем результат в base64 для передачи
	}
	function RSAdecrypt($code, $privateKey) {
	    $code = base64_decode($code); // Декодируем из base64
	    openssl_private_decrypt($code, $RSAresult, $privateKey);
	    return $RSAresult;
	}

	/*--------------------------------------------------------
	
	--------------------------------------------------------*/

	//функции шифрования AES
	function AESencrypt($code,$pass){
	    //генерируем вектор инициализации (IV)
	    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));

	    //шифруем данные
	    $aes_encrypting = openssl_encrypt($code, 'aes-256-cbc', $pass, 0, $iv);

	    //возвращаем данные вместе с iv
	    return base64_encode($aes_encrypting.'::'.$iv);
	}
	function AESdecrypt($code, $pass){
		$code = base64_decode($code);
	    //разделяем код и iv
	    list($code, $iv) = explode('::', $code, 2);
	    //расшифровываем данные
	    $aes_decrypting = openssl_decrypt($code, 'aes-256-cbc', $pass, 0,$iv);
	    return $aes_decrypting;
	}

	//функция генерации рандомного пароля
	function genPass($size){
	    $simbols = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ&%#-_{}';

	    //начальное значение пароля
	    $password = '';
	    for($i=0;$i<$size;$i++){
	        $ind = random_int(0, mb_strlen($simbols)-1);
	        $password.=$simbols[$ind];
	    }
	    return $password;
	}
/*-----------------------------------------------------------*/

/*-----------------------Функционал--------------------------*/
	function checkRole($iduser, $sql){
		$select_role = $sql->query("SELECT `id_user`, `role` FROM `users_role` WHERE `id_user` = '$iduser'");
		$res_role = $select_role->fetch_array();
		if(!empty($res_role['id_user'])){
			return $res_role['role'];
		}
		else{
			return "user";
		}
	}
	function newAES($id, $pass, $sql){
		//создание AES ключей и сохранение в базу данных
		//подготавливаем ключ к данным 
		$secretKey = genPass(32);
		$AESres = AESencrypt($secretKey, $pass);
		$date = date('Y-m-d H:i:s');
		$sql->query("INSERT INTO `users_has_pass`(`id_user`, `cry_pass`, `date_create`) VALUES ('$id','$AESres','$date')");
	}
	function takeAES($id, $pass, $sql){
		$select_aes_key = $sql->query("SELECT `cry_pass` FROM `users_has_pass` WHERE `id_user` = '$id'");
		$res_aes_key = $select_aes_key->fetch_array();
		$AESres = AESdecrypt($res_aes_key['cry_pass'], $pass);
		$_SESSION['key'] = $AESres;
	}
	function newRSA($id, $sql){
		// Генерация ключей
		$keys = generateRSAKeys();
		$n = $keys['public'];
		$d = AESencrypt($keys['private'], $_SESSION['key']);
		$date = date('Y-m-d H:i:s');
		$sql->query("INSERT INTO `users_has_key`(`id_user`, `key_public`, `key_private`, `date_create`) VALUES ('$id','$n','$d','$date')");
	}
	function takeRSA($id, $pass, $sql){
		$select_rsa_key = $sql->query("SELECT `key_public`, `key_private` FROM `users_has_key` WHERE `id_user` = '$id'");
		$res_rsa_key = $select_rsa_key->fetch_array();
		$n = $res_rsa_key['key_public'];
		$d = AESdecrypt($res_rsa_key['key_private'], $pass);
		return [
			'n' => $n,
			'd' => $d,
		];
	}
	function takeelseRSA($id,$sql){
		$select_rsa_key = $sql->query("SELECT `key_public` FROM `users_has_key` WHERE `id_user` = '$id'");
		$res_rsa_key = $select_rsa_key->fetch_array();
		$n = $res_rsa_key['key_public'];
		return $n;
	}
	function takeAdminRSA($sql){
		$select_rsa_key = $sql->query("SELECT `users_role`.`id_user`, `users_has_key`.`key_public` FROM `users_role` JOIN `users_has_key` ON `users_has_key`.`id_user` = `users_role`.`id_user` WHERE `users_role`.`role` = 'admin' OR `users_role`.`role` = 'moderator'");
		$i=0;
		while($res_rsa_key[$i]=$select_rsa_key->fetch_array())$i++;
		return $res_rsa_key;
	}
	//получаем публичный ключ всей модерации и администрации (если его не существует, то отправляем empty)
	function takeModerRSA($sql){
		$select_rsa_key = $sql->query("SELECT `key_public` FROM `admin_has_key` WHERE `status` = 'new';");
		$res_rsa_key = $select_rsa_key->fetch_array();
		if(!empty($res_rsa_key['key_public'])) return $res_rsa_key['key_public'];
		else return "";
	}
	//получаем приватный ключ всей модерации и администрации (если его не сущетствует, то отправляем empty)
	function takePrivateModer($sql, $type = "new"){
		if((checkRole($_SESSION['id'], $sql) == "moderator" && $_SESSION['role'] == "moderator") || (checkRole($_SESSION['id'], $sql) == "admin" && $_SESSION['role'] == "admin")){
			$idMod = $_SESSION['id'];
			//находим свой админ пароль
			$select_new_pass = $sql->query("SELECT `cry_pass` FROM `admin_has_pass` WHERE `id_user` = '$idMod' AND `status` = 'accept'");
			$res_new_pass = $select_new_pass->fetch_array();
			if(!empty($res_new_pass['cry_pass'])){
				//пароль найден. дешифруем и получаем private ключ администрации
				$code = AESdecrypt($res_new_pass['cry_pass'],$_SESSION['key']);
				$sel_key = $sql->query("SELECT `key_private` FROM `admin_has_key` WHERE `status` = '$type'");
				$res_key = $sel_key->fetch_array();
				$key = $res_key['key_private'];
				$code = AESdecrypt($key, $code);
				//ключ модерации получен, выводим
				return $code;
			}
			else return "";

		}
		else return "";
	}
	//поиск шифрованного пароля у пользователя (admin_has_pass, users_has_key, users_has_pess) true - пароль есть
	function checkCrypto($id, $table, $sql){
		$select_crypto = $sql->query("SELECT `id_user` FROM `$table` WHERE `id_user` = '$id'");
		$rescrypto = $select_crypto->fetch_array();
		if (!empty($rescrypto['id_user'])) {
			return true;
		}
		else return false;
	}

	//работа с отношениями
	function newRelation($idfrom,$idto, $date, $sql){
		$relKey = genPass(32);
		
		$MyKey = AESencrypt($relKey,$_SESSION['key']);
		$RecipientN = takeelseRSA($idto, $sql);
		$RecipientKey = RSAencrypt($relKey, $RecipientN);
		//отправляем ключ себе и получателю
		$sql->query("INSERT INTO `users_has_relation`(`id_user_from`, `id_user_to`, `cry_pass`, `status`, `date_create`) VALUES ('$idfrom','$idto','$MyKey','accept','$date')");
		$sql->query("INSERT INTO `users_has_relation`(`id_user_from`, `id_user_to`, `cry_pass`, `status`, `date_create`) VALUES ('$idto','$idfrom','$RecipientKey','new','$date')");
	}
	function takeRelation($idfrom,$idto, $sql){
		$select_relation = $sql->query("SELECT `cry_pass` FROM `users_has_relation` WHERE `id_user_from` = '$idfrom' AND `id_user_to` = '$idto'");
		$res_relation = $select_relation->fetch_array();
		return AESdecrypt($res_relation['cry_pass'], $_SESSION['key']);
	}
	function takeAllRelation($idfrom, $sql){
		$select_relation = $sql->query("SELECT `cry_pass`, `id_user_to` FROM `users_has_relation` WHERE `id_user_from` = '$idfrom'");
		
		$i=0;
		$keys[0]['pass'] = "";
		$keys[0]['id_user_to'] = "";
		while($res_relation = $select_relation->fetch_array()){
			$keys[$i]['pass'] = AESdecrypt($res_relation['cry_pass'], $_SESSION['key']);
			$keys[$i]['id_user_to'] = $res_relation['id_user_to'];
			$i++;
		}
		return $keys;
	}
	function searchRelation($idfrom, $idto, $sql){
		$select_relation = $sql->query("SELECT count(`id_rel`) as `count` FROM `users_has_relation` WHERE (`id_user_from` = '$idfrom' AND `id_user_to` = '$idto') OR (`id_user_from` = '$idto' AND `id_user_to` = '$idfrom')");
		$res_relation = $select_relation->fetch_array();
		if($res_relation['count']!=2){
			return false;
		}
		else return true;
	}
	function searchAdminRSA($sql){
		//проверяем наличие ключа
		$select_key = $sql->query("SELECT * FROM `admin_has_key`");
		$res_key = $select_key->fetch_array();
		if(!empty($res_key['id_key'])){
			return true;
		}
		else return false;
	}
	function takePrivateAdmin($pass, $sql){
		//дешифруем собственный пароль к админ ключу
		$privateKey = AESdecrypt($pass, $_SESSION['key']);
		return $privateKey;
	}
	//функция шифрования ФИО
	function createFIO($idFIO, $name1, $name2,$name3,$sql){
		//генерируем ключ для шифрования
		$xFIO = genPass(32);
		//зашифровываем каждое из имен
		//фамилия
		$name1 = AESencrypt($name1, $xFIO);
		//имя
		$name2 = AESencrypt($name2, $xFIO);
		//отчество
		$name3 = AESencrypt($name3, $xFIO);
		//удаляем старую запись, если такая есть
		$sql->query("DELETE FROM `users_info` WHERE `id_user` = '$idFIO'");
		//отправляем ФИО в базу даных
		$sql->query("
			INSERT INTO `users_info`(`id_user`, `lname`, `fname`, `mname`) 
			VALUES ('$idFIO','$name1','$name2','$name3');
		");

		//получаем админский публичный ключ для второй шифровки
		$modRSA = takeModerRSA($sql);
		//если ключа не существует, то отправляем пустой пароль для администрации
		if($modRSA != ""){
			$modRSA = RSAencrypt($xFIO, $modRSA);
		}
		//Зашифровываем секретный пароль личным паролем
		$xFIO = AESencrypt($xFIO, $_SESSION['key']);

		//удаляем старую запись, если такая есть
		$sql->query("DELETE FROM `users_info_key` WHERE `id_user` = '$idFIO'");
		//отправляем получившиеся коды в базу данных
		$sql->query("INSERT INTO `users_info_key`(`id_user`, `personalKey`, `adminKey`) VALUES ('$idFIO','$xFIO','$modRSA')");
	}
	//функция получения ФИО
	function getFIO($sql){
		$idFIO = $_SESSION['id'];
		//запрашиваем в базе данных ключ к фио и его ключ к дешифровке
		$select_FIO = $sql->query("SELECT `users_info_key`.`personalKey`, `users_info`.`lname`, `users_info`.`fname`, `users_info`.`mname` FROM `users_info` JOIN `users_info_key` ON `users_info_key`.`id_user` = `users_info`.`id_user` WHERE `users_info`.`id_user` = '$idFIO';");
		$fio = $select_FIO->fetch_array();
		if(!empty($fio['personalKey'])){
			$key = AESdecrypt($fio['personalKey'], $_SESSION['key']);
			$_SESSION['lname'] = AESdecrypt($fio['lname'], $key);
			$_SESSION['fname'] = AESdecrypt($fio['fname'], $key);
			$_SESSION['mname'] = AESdecrypt($fio['mname'], $key);

			//получаем админский публичный ключ для второй шифровки
			$modRSA = takeModerRSA($sql);
			if($modRSA != ""){
				$modRSA = RSAencrypt($key, $modRSA);
				//Зашифровываем секретный пароль личным паролем
				$sql->query("UPDATE `users_info_key` SET `adminKey`='$modRSA' WHERE `id_user`='$idFIO'"); // AND `adminKey`=''
			}
		}
		else {
			createFIO($idFIO, "Иванов", "Иван", "Иванович",$sql);
			getFIO($sql);
		}
	}
	function takeFIO($idUser, $sql, $type=false){
		//задаем ФИО по умолчанию на случай неудачи
		$FIO = ["Иванов", "Иван", "Иванович"];

		if(!$type && $_SESSION['id']==$idUser){
			$select_FIO = $sql->query("SELECT `users_info_key`.`personalKey`, `users_info`.`lname`, `users_info`.`fname`, `users_info`.`mname` FROM `users_info` JOIN `users_info_key` ON `users_info_key`.`id_user` = `users_info`.`id_user` WHERE `users_info`.`id_user` = '$idUser';");
			$res_FIO = $select_FIO->fetch_array();
			if(!empty($res_FIO['lname'])){
				$key = AESdecrypt($res_FIO['personalKey'], $_SESSION['key']);
				$FIO[0] = AESdecrypt($res_FIO['lname'], $key);
				$FIO[1] = AESdecrypt($res_FIO['fname'], $key);
				$FIO[2] = AESdecrypt($res_FIO['mname'], $key);
			}
			

		}
		//если мы берем id пользователя, то удостоверяемся, что мы имеем право доступа
		else if ($type && ((checkRole($_SESSION['id'], $sql) == "moderator" && $_SESSION['role'] == "moderator") || (checkRole($_SESSION['id'], $sql) == "admin" && $_SESSION['role'] == "admin"))){
			$select_FIO = $sql->query("SELECT `users_info_key`.`adminKey`, `users_info`.`lname`, `users_info`.`fname`, `users_info`.`mname` FROM `users_info` JOIN `users_info_key` ON `users_info_key`.`id_user` = `users_info`.`id_user` WHERE `users_info`.`id_user` = '$idUser';");
			$res_FIO = $select_FIO->fetch_array();
			if(!empty($res_FIO['adminKey'])){
				$key = takePrivateModer($sql);
				if($key != ""){
					$key = RSAdecrypt($res_FIO['adminKey'],$key);
					if(!empty($key)){
						//RSA есть, теперь дешифруем key фио пользователя
						$FIO[0] = AESdecrypt($res_FIO['lname'], $key);
						$FIO[1] = AESdecrypt($res_FIO['fname'], $key);
						$FIO[2] = AESdecrypt($res_FIO['mname'], $key);
					}
				}
				
			}
			
			
		}
		

		return $FIO;
	}
	//регистрация - создание ключей
	function registration($id, $pass, $sql){
		newAES($id, $pass, $sql);
		takeAES($id, $pass, $sql);
		newRSA($id, $sql);
	}
	//авторизация - создание ключей, если необходимо
	function authentication($id, $pass, $sql){
		if(!checkCrypto($id, "users_has_pass", $sql)){
			newAES($id, $pass, $sql);
		}
		if(!checkCrypto($id, "users_has_key", $sql)){
			newRSA($id, $pass, $sql);
		}
		takeAES($id, $pass, $sql);	
	}
	//процедуры, будучи авторизованным на любой из страниц
	if(!empty($_SESSION['id'])){
		//остановка сервиса клиенту, если пропали ключи
		if(!checkCrypto($_SESSION['id'], "users_has_pass", $sql) || !checkCrypto($_SESSION['id'], "users_has_key", $sql)){
			$filename = "";
			if(file_exists("exit.php")) $filename = "exit.php";
			else if(file_exists("settings/exit.php")) $filename = "settings/exit.php";
			else if(file_exists("../settings/exit.php")) $filename = "../settings/exit.php";
			else if(file_exists("../../settings/exit.php")) $filename = "../../settings/exit.php";
			header("location: ".$filename);
			exit();
		}
		//поиск отношений
		acceptingRelation($sql);
		acceptRSA($sql);
		if(!searchAdminRSA($sql)){
			getRSAadmin($sql);
		}
		//контроль паролей администрации
		controlPass($_SESSION['id'], $sql);
		//передача паролей к сообщениям, если оппонент потерял его
		giveRelKey($_SESSION['id'], $sql);
		
		//делаем пароли просроченными
		destruction($sql);
		//процедура контроля генерированных паролей
		updateUsersRSA($_SESSION['id'], $sql, $timeline_personal_RSA);
		updateUsersRel($_SESSION['id'],$sql,$timeline_relation_u2u);
		updateAdminRSA($_SESSION['id'],$sql,$timeline_admin_RSA);
		
	}
	//отправка сообщений
	function sending($idFrom, $idTo, $sub, $mes, $sql, $type = "ДОСТАВЛЕНО"){
		//получаем дату отправления
		$date = date('Y-m-d H:i:s');

		//получаем ключ отношения
		if(!searchRelation($idFrom, $idTo, $sql)){
			newRelation($idFrom,$idTo, $date, $sql);
			$relKey = takeRelation($idFrom, $idTo, $sql);
		}
		else{
			$relKey = takeRelation($idFrom, $idTo, $sql);
		}

		$sub = AESencrypt($sub, $relKey);
		$mes = AESencrypt($mes, $relKey);
		//отправляем письмо получателю
		$sql->query("INSERT INTO `messages`(`id_user_from`, `id_user_to`, `subject`, `message`, `sended_at`) VALUES ('$idFrom','$idTo','$sub','$mes','$date')");
		//находим сообщение для определения статуса письма
		$select_mes = $sql->query("SELECT `id_message` FROM `messages` WHERE `id_user_from` = '$idFrom' AND `id_user_to` = '$idTo' AND `subject` = '$sub' AND `message` = '$mes' AND `sended_at` = '$date'");
		$res_mes = $select_mes->fetch_array();
		$idmes = $res_mes['id_message'];
		$select_status=$sql->query("SELECT * FROM `messages_status` WHERE `id_message` = '$idmes'");
		$res_status = $select_status->fetch_array();
		//задаем статус
		if(empty($res_status['id_message'])){
			$sql->query("INSERT INTO `messages_status`(`id_message`, `status`) VALUES ('$idmes','$type')");
		}
	}
	function addReportRel($idmes,$sql){
		$idUser = $_SESSION['id'];
		//получаем информацию о сообщении (поиск по id сообщения, а так же письмо должно быть адресованно нам)
		$select_mes = $sql->query("SELECT `id_user_from` FROM `messages` WHERE `id_message` = '$idmes' AND  `id_user_to` = '$idUser'");
		$mes = $select_mes->fetch_array();
		if(!empty($mes['id_user_from'])){
			//получаем пароль отношения
			$idUser1 = $mes['id_user_from'];
			$select_mes = $sql->query("SELECT `cry_pass` FROM `users_has_relation` WHERE `id_user_to` = '$idUser1' AND `id_user_from` = '$idUser'");
			$mes = $select_mes->fetch_array();
			if(!empty($mes['cry_pass'])){
				$key = AESdecrypt($mes['cry_pass'],$_SESSION['key']);
				//получаем PUBLIC RSA администрации и отправляем им зашифрованный ключ
				$admKey = takeModerRSA($sql);
				if($admKey!=""){
					$key = RSAencrypt($key, $admKey);
					$date = date("Y-m-d H:i:s");
					//проверка на то, существует ли уже подобная запись (если да, то ничего не делаем):
					$select_mes = $sql->query("SELECT `id_rel` FROM `admin_has_users` WHERE (`id_user1` = '$idUser' AND `id_user2` = '$idUser1') OR (`id_user1` = '$idUser1' AND `id_user2` = '$idUser')");
					$mes = $select_mes->fetch_array();
					if(empty($mes['id_rel'])){
						$sql->query("INSERT INTO `admin_has_users`(`id_user1`, `id_user2`, `cry_pass`, `date_create`) VALUES ('$idUser','$idUser1','$key','$date')");
					}
					
				}
			}
		}
	}
	//единичная расшифровка сообщений
	function decryptMessage($message, $sql){
		if($message['id_user_to'] == $_SESSION['id']){
			$key = takeRelation($message['id_user_to'],$message['id_user_from'], $sql);
		}
		else{
			$key = takeRelation($message['id_user_from'],$message['id_user_to'], $sql);
		}
		$message['subject'] = AESdecrypt($message['subject'], $key);
		$message['message'] = AESdecrypt($message['message'], $key);
		return $message;
	}
	function decryptReport($message, $sql){
		if((checkRole($_SESSION['id'], $sql) == "moderator" && $_SESSION['role'] == "moderator") || (checkRole($_SESSION['id'], $sql) == "admin" && $_SESSION['role'] == "admin")){
			//ищем отношение в админских архивах
			$from = $message['id_user_from'];
			$to = $message['id_user_to'];
			$select_mes = $sql->query("SELECT `id_rel`,`cry_pass` FROM `admin_has_users` WHERE (`id_user1` = '$to' AND `id_user2` = '$from') OR (`id_user1` = '$from' AND `id_user2` = '$to')");
			$mes = $select_mes->fetch_array();
			if(!empty($mes['id_rel'])){
				//расшифровываем ключ отношений и расшифровываем само сообщение
				$key = takePrivateModer($sql);
				if($key!=""){
					$key = RSAdecrypt($mes['cry_pass'], $key);
					$message['subject'] = AESdecrypt($message['subject'], $key);
					$message['message'] = AESdecrypt($message['message'], $key);
				}
				else{
					header("location: ../reports.php");
					exit();
				}
			}
			return $message;

		}
	}
	//расшифровка сообщений в списке
	function decryptItem($message, $sql){
		$keys = takeAllRelation($_SESSION['id'], $sql);
		for($i=0;$i<count($message)-1;$i++){
			//во время вывода всех сообщений id_user_from поменялся на login. придется сделать костыль, который получит новую переменную для вывода id
			$idFrom = $message[$i]['id_user_from']; 
			$select_from = $sql->query("SELECT `id_user` FROM `users` WHERE `login` = '$idFrom'");
			$res_from = $select_from->fetch_array();
			$idFrom = $res_from['id_user'];
			for($j = 0; $j<count($keys); $j++){
				if($idFrom==$keys[$j]['id_user_to']){
					$message[$i]['subject'] = AESdecrypt($message[$i]['subject'], $keys[$j]['pass']);
					break;
				}
			}
		}	
		return $message;
	}
	//проверка и принятие отношения
	function acceptingRelation($sql){
		$id = $_SESSION['id'];
		//поиск новых отношений
		$select_new_rel = $sql->query("SELECT `id_rel`, `cry_pass` FROM `users_has_relation` WHERE `status` = 'new' AND `id_user_from` = '$id'");
		while($res_new_rel = $select_new_rel->fetch_array()){
			if(!empty($res_new_rel['cry_pass'])){
				$idRel = $res_new_rel['id_rel'];
				$keys = takeRSA($_SESSION['id'], $_SESSION['key'], $sql);
				$keyRelation = AESencrypt(RSAdecrypt($res_new_rel['cry_pass'], $keys['d']), $_SESSION['key']);
				$sql->query("UPDATE `users_has_relation` SET `cry_pass`='$keyRelation',`status`='accept' WHERE `id_rel`='$idRel'");
			}
		}
	}

	//администрация и модерация
	function getRSAadmin($sql){
		$id = $_SESSION['id'];
		$select_role = $sql->query("SELECT * FROM `users_role` WHERE `id_user` = '$id' AND `role` = 'moderator'");
		$role = $select_role->fetch_array();
		if(!empty($role['id_user'])){
			//генерируем новый пароль
			$keys = generateRSAKeys();
			$pass = genPass(32);
			$n = $keys['public'];
			$d = AESencrypt($keys['private'],$pass);
			$date = date('Y-m-d H:i:s');
			$sql->query("INSERT INTO `admin_has_key`(`key_public`, `key_private`, `status`, `date_create`) VALUES ('$n','$d','new','$date')");

			//отправляем всем активным админам и модерам приватный ключ через RSA
			$users = takeAdminRSA($sql);
			//очищаем таблицу подчистую перед вводом
			$sql->query("DELETE FROM `admin_has_pass` WHERE 1");

			for($i=0;$i<count($users)-1;$i++){
				$idadmin = $users[$i]['id_user'];
				$code = RSAencrypt($pass, $users[$i]['key_public']);
				//отправляем приватный ключ всем админам и модерам
				$sql->query("INSERT INTO `admin_has_pass`(`id_user`, `cry_pass`, `status`) VALUES ('$idadmin','$code','new')");
			}
			acceptRSA($sql);
		}
	}
	//получаем новый пароль
	function acceptRSA($sql){
		$id = $_SESSION['id'];
		//находим новый пароль
		$select_new_pass = $sql->query("SELECT `cry_pass` FROM `admin_has_pass` WHERE `id_user` = '$id' AND `status` = 'new'");
		$res_new_pass = $select_new_pass->fetch_array();
		if(!empty($res_new_pass['cry_pass'])){
			//пароль найден. дешифруем и зашифровываем по своему
			$keys = takeRSA($id, $_SESSION['key'], $sql);
			$code = RSAdecrypt($res_new_pass['cry_pass'], $keys['d']);
			$code = AESencrypt($code,$_SESSION['key']);
			$sql->query("UPDATE `admin_has_pass` SET `cry_pass`='$code',`status`='accept' WHERE `id_user`='$id';");
		}
	}

	function controlPass($idm, $sql){
		//первая проверка для сессии, а вторая на случая, если каким то чудом изменилась роль в сессии без чьего либо ведома
		$id = $_SESSION['id'];
		$select_role = $sql->query("SELECT * FROM `users_role` WHERE `id_user` = '$id' AND `role` = 'moderator'");
		$role = $select_role->fetch_array();
		if(!empty($role['id_user'])){
			//если мы админ, то выдаем всем админам пароль, если у них его не было
			if(checkRole($_SESSION['id'],$sql) == "moderator"){
				//проверяем, есть ли у нас пароль. Если нет, то ничего не делаем
				$sel_pas = $sql->query("SELECT `cry_pass` FROM `admin_has_pass` WHERE `id_user` = '$idm'");
				$res_pass = $sel_pas->fetch_array();
				if(!empty($res_pass['cry_pass'])){
					//дешифруем собственный пароль, получаем private RSA key
					$key = takePrivateAdmin($res_pass['cry_pass'], $sql);
					//ищем всех админов и модераторов, у которых нет общих паролей
					$select_admin_without_pass = $sql->query("SELECT `users_role`.`id_user`, `users_has_key`.`key_public` FROM `users_role` JOIN `users_has_key` ON `users_has_key`.`id_user` = `users_role`.`id_user` WHERE `users_role`.`id_user` NOT IN(SELECT `id_user` FROM `admin_has_pass`) AND (`role` = 'admin' OR `role` = 'moderator');");
					while($res_admins = $select_admin_without_pass->fetch_array()){
						if(!empty($res_admins['id_user'])){
							//пользователь найден
							$x = RSAencrypt($key, $res_admins['key_public']);
							$y = $res_admins['id_user'];
							//удаляем строчку, с паролем (вдруг она есть)
							$sql->query("DELETE FROM `admin_has_pass` WHERE `id_user` = '$y'");
							//отправляем новый пароль с пометкой новый
							$sql->query("INSERT INTO `admin_has_pass`(`id_user`, `cry_pass`, `status`) VALUES ('$y','$x','new')");
						}
					}

					//ищем всех пользователей с секретным паролем и удаляем
					$select_admin_without_pass = $sql->query("SELECT `users_role`.`id_user`, `users_has_key`.`key_public` FROM `users_role` JOIN `users_has_key` ON `users_has_key`.`id_user` = `users_role`.`id_user` WHERE `users_role`.`id_user` IN(SELECT `id_user` FROM `admin_has_pass`) AND NOT `role` = 'admin' AND NOT `role` = 'moderator';");
					while($res_admins = $select_admin_without_pass->fetch_array()){
						if(!empty($res_admins['id_user'])){
							$y = $res_admins['id_user'];
							//удаляем строчку, с паролем (вдруг она есть)
							$sql->query("DELETE FROM `admin_has_pass` WHERE `id_user` = '$y'");
						}
					}
				}
				
			} 	
		}
		//если мы не модератор и не админ, то удаляем пароль
		else if($_SESSION['role'] != 'admin'){
			$sql->query("DELETE FROM `admin_has_pass` WHERE `id_user` = '$idm'");
		}		
	}
/*-----------------------------------------------------------*/


/*-------------------Обновление паролей----------------------*/
	/*
		функционал
		checkTimeLine - проверка актуальности паролей (проверено)
		updateUsersRSA - замена ключей для принятия паролей от сообщений (проверено)
		updateUsersAES - замена личного ключа от личного кабинета пользователя (проверено)
		updateUsersRel - замена общего ключа от сообщений (проверено)
		updateAdminRSA - замена админского ключа от всех репортов
		giveRelKey - передача общего ключа от сообщений при потере сего у ответчика (проверено)
		destruction - сброс всех паролей (не работает. Причина: есть ошибка в предыдущих функциях)


	*/
	//проверка актуальности паролей false - пароль просрочен
	function checkTimeLine($id, $table, $time, $sql, $type = "id_user"){
		if($type!="adminpass")$select_time = $sql->query("SELECT `date_create` FROM `$table` WHERE `$type` = '$id'");
		else $select_time = $sql->query("SELECT `date_create` FROM `$table`");
		$res_time = $select_time->fetch_array();
		//смотрим разницу в днях
		$newdate = new DateTime();
		$olddate = new DateTime($res_time['date_create']);
		$diff = $newdate->diff($olddate);
		$diff = $diff->days;
		if($time<$diff){
			return false;
		}
		else return true;
	}
	function updateUsersRSA($id, $sql, $time){
		//проверка наличия пароля
		if(checkCrypto($id, 'users_has_key', $sql)){
			if(!checkTimeLine($id, 'users_has_key', $time, $sql)){
				//пароль просрочен, генерируем новый RSA 
				$keys = generateRSAKeys();
				$pub = $keys['public'];
				$priv = AESencrypt($keys['private'], $_SESSION['key']);
				$date = date("Y-m-d H:i:s");

				//пароли готовы, расшифровываем новые отношения, удаляем старую запись с ключами и создаем новую
				//получаем новые отношения
				acceptingRelation($sql);
				acceptRSA($sql);
				//удаляем запись RSA
				$sql->query("DELETE FROM `users_has_key` WHERE `id_user` = '$id'");
				//записываем новую
				$sql->query("INSERT INTO `users_has_key`(`id_user`, `key_public`, `key_private`, `date_create`) VALUES ('$id','$pub','$priv','$date')");

			}
				
		}	
	}
	function updateUsersAES($id, $pass, $sql, $time){
		
		//проверка наличия пароля
		if(checkCrypto($id, 'users_has_pass', $sql)){
			if(!checkTimeLine($id, 'users_has_pass', $time, $sql)){
				
				//пароль просрочен
				//генерируем новый ключ
				$key = genPass(32);
				$date = date("Y-m-d H:i:s");
				//дешифруем данные, которые будут перешифрованы
				//ФИО
				$FIO = takeFIO($id, $sql);
				
				//Закрытый ключ RSA
				$RSA = takeRSA($id, $_SESSION['key'], $sql);
				//все отношения
				$relation = takeAllRelation($id, $sql);
				//админпароль, если мы администратор или модератор
				if($_SESSION['role'] == "admin" || $_SESSION['role'] == "moderator"){
					$select_pass = $sql->query("SELECT `cry_pass` FROM `admin_has_pass` WHERE `id_user` = '$id' AND `status` = 'accept'");
					$res_pass = $select_pass->fetch_array();
					if(!empty($res_pass['cry_pass'])){
						$adminpass = AESencrypt(AESdecrypt($res_pass['cry_pass'],$_SESSION['key']), $key);
						$sql->query("UPDATE `admin_has_pass` SET `cry_pass`='$adminpass' WHERE `id_user`='$id'");
					}
				}
				//заключаем AES ключ в сессию
				$_SESSION['key'] = $key;

				//отправляем в базу данных новый личный AES
				$key = AESencrypt($key, $pass);
				$sql->query("DELETE FROM `users_has_pass` WHERE `id_user` = '$id';");
				$sql->query("INSERT INTO `users_has_pass`(`id_user`, `cry_pass`, `date_create`) VALUES ('$id','$key','$date');");

				//осуществляем перезапись всех данных
				//ФИО
				createFIO($id, $FIO[0], $FIO[1],$FIO[2],$sql);
				$FIO = takeFIO($id, $sql);
				//Закрытый ключ RSA
				$priv = AESencrypt($RSA['d'], $_SESSION['key']);
				$pub = $RSA['n'];
				$sql->query("DELETE FROM `users_has_key` WHERE `id_user` = '$id';");
				$sql->query("INSERT INTO `users_has_key`(`id_user`, `key_public`, `key_private`, `date_create`) VALUES ('$id','$pub','$priv','$date');");
				//отношения
				for($i=0;$i<count($relation); $i++){
					if(!empty($relation[$i]['id_user_to'])){
						$idto = $relation[$i]['id_user_to'];
						$pass = $relation[$i]['pass'];
						//зашифровываем и отправляем себе ключ отношения
						$key = AESencrypt($pass, $_SESSION['key']);
						//принимаем все новые отношения за период работы функции
						//если это переписка с самим с собой
						if($id == $idto){
							$sql->query("DELETE FROM `users_has_relation` WHERE `id_user_from` = '$id' AND `id_user_to` = '$idto' AND `id_user_from`=`id_user_to`;");
							$sql->query("INSERT INTO `users_has_relation`(`id_user_from`, `id_user_to`, `cry_pass`, `status`, `date_create`) VALUES ('$id','$idto','$key','accept','$date')");

							//берем личный public RSA
							$key = RSAencrypt($pass, $pub);
							$sql->query("INSERT INTO `users_has_relation`(`id_user_from`, `id_user_to`, `cry_pass`, `status`, `date_create`) VALUES ('$id','$idto','$key','new','$date')");
						}
						else{
							$sql->query("DELETE FROM `users_has_relation` WHERE `id_user_from` = '$id' AND `id_user_to` = '$idto';");
							$sql->query("INSERT INTO `users_has_relation`(`id_user_from`, `id_user_to`, `cry_pass`, `status`, `date_create`) VALUES ('$id','$idto','$key','accept','$date')");	
						}						
					}	
				}

			}
		}
	}
	function updateUsersRel($id,$sql,$time){
		//здесь будет осуществляться работа следующего характера:
		//берем список всех просроченных отношений и начинается цикл веселья
		//0. если статус данного пароля 'change', то игнорируем, ибо над ним уже ведется работа. В противном случае, пишем этот статус мы
		//1. генерируем пароль, чтоб не терять время
		//2. дешифруем абсолютно все сообщения между вами и $i собеседником и делаем статус 
		//3. зашифровываем обратно, но под новым ключом
		//4. обновляем базу данных (не удаляем, а только обновляем)
		//5. зашифровываем пароль под своим ключом и отправляем себе
		//6. зашифровываем пароль под публичным ключом и отправляем получателю
		//7. зашифровываем пароль под админским паролем и отправляем администрации, если он был ранее отправлен

		$date = date("Y-m-d H:i:s");
		//находим активные пароли
		$sel_mes = $sql->query("SELECT `id_rel`, `id_user_to`, `cry_pass`, `status`, `date_create` FROM `users_has_relation` WHERE `id_user_from` = '$id' AND `status` = 'accept'");
		while($mes = $sel_mes->fetch_array()){
			//проверяем просроченность пароля
			if(!checkTimeLine($id, 'users_has_relation', $time, $sql, "id_user_from")){

				//пароль просрочен, надо заменить
				//ставим статус на change
				$idrel = $mes['id_rel'];
				$idto = $mes['id_user_to'];
				//$sql->query("UPDATE `users_has_relation` SET `status`='change' WHERE `id_rel`='$idrel'");
				//генерируем новый пароль
				$key = genPass(32);

				//дешифруем пароль
				$mes['cry_pass'] = AESdecrypt($mes['cry_pass'],$_SESSION['key']);


					

				//осуществляем запрос в базу данных для извлечения абсолютно всех сообщений между нами и получателем
				$sel_message = $sql->query("SELECT `id_message`, `subject`, `message`, `sended_at` FROM `messages` WHERE (`id_user_from` = '$id' AND `id_user_to` = '$idto') OR (`id_user_from` = '$idto' AND `id_user_to` = '$id')");
				while($message = $sel_message->fetch_array()){
					if(!empty($message['id_message'])){
						$idmessage = $message['id_message'];
						$sub = AESdecrypt($message['subject'], $mes['cry_pass']);
						$sub = AESencrypt($sub, $key);
						$text = AESencrypt(AESdecrypt($message['message'], $mes['cry_pass']), $key);
						//после передешифровки сообщений обновляем запись:
						$sql->query("UPDATE `messages` SET `subject`='$sub',`message`='$text' WHERE `id_message`='$idmessage'");
					}	
				}
				
				//сообщения перешифрованы. Теперь отправляем пароль себе и получателю
				$code = AESencrypt($key, $_SESSION['key']);
				//сперва удалим старую запись
				$sql->query("DELETE FROM `users_has_relation` WHERE (`id_user_from` = '$id' AND `id_user_to` = '$idto') OR (`id_user_from` = '$idto' AND `id_user_to` = '$id')");
				//отправляем ключ себе
				$sql->query("INSERT INTO `users_has_relation`(`id_user_from`, `id_user_to`, `cry_pass`, `status`, `date_create`) VALUES ('$id','$idto','$code','accept','$date')");
				//запрашиваем RSA получателя
				$pub = takeelseRSA($idto, $sql);
				//зашифровываем ключ
				$code = RSAencrypt($key, $pub);
				//отправляем ключ получателю
				$sql->query("INSERT INTO `users_has_relation`(`id_user_from`, `id_user_to`, `cry_pass`, `status`, `date_create`) VALUES ('$idto','$id','$code','new','$date')");

				//проверяем, есть ли наш ключ у администрации
				$sel_admin_has_key = $sql->query("SELECT `id_rel`, `id_user1`, `id_user2`, `cry_pass` FROM `admin_has_users` WHERE (`id_user1` = '$id' AND `id_user2` = '$idto') OR (`id_user1` = '$idto' AND `id_user2` = '$id')");
				$admin_has_key = $sel_admin_has_key->fetch_array();
				if(!empty($admin_has_key['id_rel'])){
					//наш пароль есть у администрации, обновим его
					//запрашиваем админский пароль
					$pub = takeModerRSA($sql);
					if($pub != ""){
						//админ-пароль есть, шифруем и отправляем
						$code = RSAencrypt($key, $pub);
						$sql->query("UPDATE `admin_has_users` SET `cry_pass`='$code', `date_create` = '$date'  WHERE (`id_user1` = '$id' AND `id_user2` = '$idto') OR (`id_user1` = '$idto' AND `id_user2` = '$id')");
					}
				}
			}
				

		}	
	}
	function updateAdminRSA($id,$sql,$time){
		/*
			1. проверка старости ключа
			2. проверяем, что пароль никто не изменяет (не должен быть статус "change")
			3. генерируем новый RSA
			4. генерируем новый ключ
			5. берем приватный ключ модератора, дешифруем и зашифровываем новым RSA все связи admin_has_users
			6. статус RSA = change
			7. замена всех ключей в связях admin_has_users
			8. замена RSA (приватный ключ зашифрован новым ключом)
			9. отправка нового ключа через публичный RSA пользователей
		*/
		if($_SESSION['id'] == $id && $_SESSION['role'] == "moderator"){
			$date = date("Y-m-d H:i:s");
			//проверяем статус пароля:
			$select_pass =  $sql->query("SELECT `id_key` FROM `admin_has_key` WHERE `status` = 'change'");
			$pass = $select_pass->fetch_array();
			//проверяем, что модератор обладает паролем
			$select_moder = $sql->query("SELECT * FROM `admin_has_pass` WHERE `status` = 'accept' AND `id_user` = '$id'");
			$pass_moder = $select_moder->fetch_array();
			if(empty($pass['id_key']) && !empty($pass_moder['id_user'])){
				//пароль в процессе изменения не найден, значит можно приступать к следующей проверке
				if(!checkTimeLine($id, 'admin_has_key', $time, $sql, "adminpass")){
					//пароль просрочен, приступаем к работе
					$select_pass =  $sql->query("SELECT `id_key` FROM `admin_has_key` WHERE `status` = 'new'");
					$pass = $select_pass->fetch_array();
					if(!empty($pass['id_key'])){
						$idpass = $pass['id_key'];
						//заменяем статус пароля на 'change', чтобы никто параллельно не мог сделать замену
						$sql->query("UPDATE `admin_has_key` SET `status`='change' WHERE `id_key`='$idpass'");
						//генерируем новый RSA и ключ
						$keys = generateRSAKeys();
						$key = genPass(32);
						$moderKey = takePrivateModer($sql,"change");
						//делаем запрос в базу данных на все записи admin_has_users
						$sel_users = $sql->query("SELECT `id_rel`, `id_user1`, `id_user2`, `cry_pass` FROM `admin_has_users`");
						//перешифровываем все данные
						while($users = $sel_users->fetch_array()){
							if(!empty($users['id_rel'])){
								$code = RSAencrypt(RSAdecrypt($users['cry_pass'], $moderKey), $keys['public']);
								$idrel = $users['id_rel'];
								//обновляем базу данных
								$sql->query("UPDATE `admin_has_users` SET `cry_pass`='$code' WHERE `id_rel`='$idrel'");
							}
							
						}
						//перешифровываем все ФИО
						$sel_users = $sql->query("SELECT `id_user`, `personalKey`, `adminKey` FROM `users_info_key`");
						while($users = $sel_users->fetch_array()){
							if(!empty($users['adminKey'])){
								$code = RSAdecrypt($users['adminKey'], $moderKey);
								if($code != ""){
									$code = RSAencrypt($code, $keys['public']);
									$idus = $users['id_user'];
									$sql->query("UPDATE `users_info_key` SET `adminKey`='$code' WHERE `id_user`='$idus'");
								}
								
							}
						}
						//зашифровываем RSA ключ, удаляем все записи в adminRSA и записываем новый пароль
						$priv = AESencrypt($keys['private'],$key);
						$pub = $keys['public'];

						$sql->query("DELETE FROM `admin_has_key` WHERE 1");
						$sql->query("INSERT INTO `admin_has_key`(`key_public`, `key_private`, `status`, `date_create`) VALUES ('$pub','$priv','new','$date')");


						//отправляем всем активным админам и модерам приватный ключ через RSA
						$admins = takeAdminRSA($sql);
						//очищаем таблицу подчистую перед вводом
						$sql->query("DELETE FROM `admin_has_pass` WHERE 1");

						for($i=0;$i<count($admins)-1;$i++){
							$idadmin = $admins[$i]['id_user'];
							$code = RSAencrypt($key, $admins[$i]['key_public']);
							//отправляем приватный ключ всем админам и модерам
							$sql->query("INSERT INTO `admin_has_pass`(`id_user`, `cry_pass`, `status`) VALUES ('$idadmin','$code','new')");
						}
						acceptRSA($sql);
					}
					
				}
			}
		}
	}
	//функция на случай, если один из переписывающихся теряет ключ
	function giveRelKey($id, $sql){
		$date = date("Y-m-d H:i:s");
		//находим список пользователей, с которыми у вас есть ключ, но они его не имеют (вероятно утерян)
		$select_mes = $sql->query("
			SELECT `id_rel`, `id_user_from`, `id_user_to`, `cry_pass`
			FROM `users_has_relation` 
			WHERE `id_rel` NOT IN (
				SELECT `1`.`id_rel`
				FROM `users_has_relation` AS `1` 
				JOIN `users_has_relation` AS `2` 
				ON `1`.`id_user_from` = `2`.`id_user_to` AND `1`.`id_user_to` = `2`.`id_user_from` AND NOT `1`.`id_rel` = `2`.`id_rel` ) 
			AND `id_user_from` = '$id';
		");
		//проходимся по всем найденным ключам
		while($mes = $select_mes->fetch_array()){
			//если мы нашли полученное отклонение - дешифруем союственный ключ и отправляем получателю
			if(!empty($mes['id_rel'])){
				$idto = $mes['id_user_to'];
				$key = takeelseRSA($idto,$sql);
				$code = RSAencrypt(AESdecrypt($mes['cry_pass'], $_SESSION['key']), $key);
				
				//на всякий случай удалим запись, если по какой то причине она есть
				$sql->query("DELETE FROM `users_has_relation` WHERE `id_user_from` = '$idto' AND `id_user_to` = '$id'");
				$sql->query("INSERT INTO `users_has_relation`(`id_user_from`, `id_user_to`, `cry_pass`, `status`, `date_create`) VALUES ('$idto','$id','$code','new','$date')");
			}	
		}	
	}
	//функция, которая устаревает все генерируемые пароли
	function destruction($sql){
		$id = $_SESSION['id'];
		$sql->query("UPDATE `users_has_key` SET `date_create`='2000-10-10 10:10:10' WHERE 1");
		$sql->query("UPDATE `users_has_pass` SET `date_create`='2000-10-10 10:10:10' WHERE 1");
		$sql->query("UPDATE `users_has_relation` SET `date_create`='2000-10-10 10:10:10' WHERE 1");
		$sql->query("UPDATE `admin_has_key` SET `date_create`='2000-10-10 10:10:10' WHERE 1");
	}
/*-----------------------------------------------------------*/
?>