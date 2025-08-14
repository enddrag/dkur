<?php
	include "settings/config.php";
	//страница для API запросов

	/*--------------------запрос на поиск совпадений-------------------------------------*/
		$result = false;
		if(isset($_POST['message1']) && isset($_POST['type1']) && isset($_POST['message2']) && isset($_POST['type2'])){
			$message = [strip_tags($_POST['message1']), strip_tags($_POST['message2'])];
			$type = [strip_tags($_POST['type1']),strip_tags($_POST['type2'])];
			for($i=0;$i<2;$i++){
				//преобразовываем тип в название таблицы и столбца
				if($type[$i] == 'check_mail'){
					$col = 'login';
				}
				else if ($type[$i] == 'check_phone') $col = 'phone';

				//преобразовываем сообщение в обработанный текст
				$mes = $message[$i];
				//делаем запрос в базу данных
				if(!empty($_SESSION['id'])){
					$iduser = $_SESSION['id']; 
					$select = $sql->query("SELECT `$col` FROM `users_contact` JOIN `users` ON `users`.`id_user` = `users_contact`.`id_user` where `$col` = '$mes' AND NOT `users`.`id_user` = '$iduser'");
				}
				else $select = $sql->query("SELECT `$col` FROM `users_contact` JOIN `users` ON `users`.`id_user` = `users_contact`.`id_user` where `$col` = '$mes'");
				
				$res = $select->fetch_array();
				if(!empty($res[$col])){
					$result = true;
					break;
				}
				else{
					$result = false;
				}
			}

			
		}
		header("Content-Type: text/json; charset=utf-8");
		echo json_encode(array(
			'result'=>$result,
		));	
	/*-----------------------------------------------------------------------------------*/
	

?>