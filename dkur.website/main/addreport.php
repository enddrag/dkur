<?
include "../settings/config.php";
if(!isset($_SESSION['id'])){
	header("location: ../signin.php");
	exit();
}

$id=$_SESSION['id'];
//проверяем на блокировку
$select_ban = $sql->query("SELECT * FROM `users_status` WHERE `status` = 'BAN' AND `id_user` = '$id'");
$res_ban=$select_ban->fetch_array();
if(!empty($res_ban['id_user'])){
	header('location: ../settings/exit.php');
	exit();
}
//проверяем на изменение статуса
$select_role = $sql->query("SELECT * FROM `users_role` WHERE `id_user` = '$id'");
$res_role=$select_role->fetch_array();
if(!empty($res_role['id_user'])){
	$_SESSION['role'] = $res_role['role'];
}



//если пользователь случайно попал на эту страницу, то его сразу выкинет
if(empty($_GET['message']) || empty($_GET['do'])){
	header("location: ../main.php");
	exit();
}
//если пользователь попал на страницу с идентификатором письма
else{
	//заключаем переменную идентификатора сообщения и онуляем переменную $_GET
	$idmes = strip_tags($_GET['message']);
	$do = strip_tags($_GET['do']);
	unset($_GET['message']);
	unset($_GET['do']);

	if($do == "report"){
		//делаем проверку, что пользователь имеет прямое отношение к письму
		$select_mes = $sql->query("SELECT * FROM `messages` WHERE `id_message` = '$idmes' AND `id_user_to`='$id'");
		$res_mes = $select_mes->fetch_array();
		if(empty($res_mes['id_message'])){
			header("location: ../main.php");
			exit();
		}

		//делаем проверку, что на этом письме еще не было жалобы
		$select_mes = $sql->query("SELECT * FROM `report` WHERE `id_message` = '$idmes'");
		$res_mes = $select_mes->fetch_array();
		if(!empty($res_mes['id_message'])){
			header("location: ../main.php");
			exit();
		}
		//создаем и отправляем доступ к письму администрации
		addReportRel($idmes,$sql);

		$date = date('Y-m-d H:i:s');
		
		//проверяем, имеет ли блокировку пользователь, на которого была жалоба
		$select_banned = $sql->query("SELECT `users_status`.`status`, `messages`.`id_user_from`, `messages`.`id_message` FROM `messages` JOIN `users_status` ON `users_status`.`id_user` = `messages`.`id_user_from`  WHERE `messages`.`id_message` = '$idmes'");
		$res_banned = $select_banned->fetch_array();
		
		//если пользователь уже заблокирован, то игнорируем заявку автоматически
		if($res_banned['status']=='BAN'){
		    $sql->query("INSERT INTO `report`(`id_message`, `status`, `reported_at`) VALUES ('$idmes','ИГНОР','$date')");
		}
		//если пользователь не заблокирован, то статус НОВАЯ
		else if ($res_banned['status']=='OK'){
		    $sql->query("INSERT INTO `report`(`id_message`, `status`, `reported_at`) VALUES ('$idmes','НОВАЯ','$date')");
		}
	}
	//если проверяющий выбирает, что делать с заявкой, то проверяется, что он нажал и действительно ли он является админом
	else if(($do == "ignore" || $do == "alert" || $do == "ban") && $_SESSION['role']=="admin"){



		//проверяем, имеется ли уже решение по данной жалобе
		$select_rep = $sql->query("SELECT * FROM `report` WHERE `id_report`='$idmes' AND `status` = 'НОВАЯ'");
		$res_rep = $select_rep->fetch_array();


		//если такая жалоба есть и статус у нее НОВАЯ, то обрабатываем запрос дальше
		if(!empty($res_rep['id_report'])){
			//заключаем в переменную идентификатор админа и дату
			$date = date('Y-m-d H:i:s');

			//проверяем наличие блокировки пользователя. Если блокировки нет, то все новые жалобы удаляются и проверка заканчивается
			$select_banned_user = $sql->query("SELECT `users`.`id_user`,`users_status`.`status` FROM `messages` JOIN `report` ON `report`.`id_message` = `messages`.`id_message` JOIN `users` ON `messages`.`id_user_from` = `users`.`id_user` JOIN `users_status` ON `users_status`.`id_user` = `users`.`id_user` WHERE `report`.`id_report` = '$idmes' AND `users_status`.`status` = 'BAN';");
			$res_banned_user = $select_banned_user->fetch_array();
			//если пользователь забанен то игнорируем все имеющиеся НОВЫЕ жалобы на него
			if(!empty($res_banned_user['status'])){
				//находим новые жалобы на пользователя
				$iduser = $res_banned_user['id_user'];
				$select_rep_to_ignore = $sql->query("SELECT `users`.`id_user`, `report`.`id_report`, `report`.`status` FROM `users` JOIN `messages` ON `messages`.`id_user_from` = `users`.`id_user` JOIN `report` ON `report`.`id_message` = `messages`.`id_message` WHERE `report`.`status` = 'НОВАЯ' AND `id_user` = '$iduser'");
				$i = 0;
				//удаляем найденный жалобы
				while($res_rep_to_ignore[$i] = $select_rep_to_ignore->fetch_array()){
					$idrep = $res_rep_to_ignore[$i]['id_report'];
					$sql->query("UPDATE `report` SET `status`='ИГНОР' WHERE `id_report` = '$idrep'");
					$i++;
				}
				header("location: reports.php");
				exit();
			}



			//если мы игнорируем сообщение, то обновляем статус жалобы на ИГНОР и отплавляем действие в журнал всех действий
			if($do == "ignore"){
				$sql->query("UPDATE `report` SET `status`='ИГНОР' WHERE `id_report` = '$idmes'");
				$sql->query("INSERT INTO `history`(`id_admin`, `id_report`, `decision`, `added_at`) VALUES ('$id','$idmes','проигнорировал','$date')");
			}
			//если мы выдаем предупреждение игроку, то: 
			//1) проверяем количество предупреждений (если уже три есть, то блокировка)
			//2) выдача предупреждения
			//3) оповещение пользователя от лица администратора, что вам было выдано предупреждение (статус ОПОВЕЩЕНИЕ), администратору не видно, а пользователь не может ответить на него
			else if ($do == "alert"){
				$select_alerts = $sql->query("SELECT `users`.`id_user`, `users_alert`.`alerts` FROM `users` JOIN `messages` ON `messages`.`id_user_from` = `users`.`id_user` JOIN `report` ON `report`.`id_message` = `messages`.`id_message` JOIN `users_alert` ON `users_alert`.`id_user` = `users`.`id_user` WHERE `report`.`id_report` = '$idmes'");
				$res_alerts=$select_alerts->fetch_array();
				//Процедура выдачи предупреждения
				$alertscount = $res_alerts['alerts']+1;
				$iduser = $res_alerts['id_user'];
				$sql->query("UPDATE `users_alert` SET `alerts`='$alertscount' WHERE `id_user`= '$iduser'");

				//если количество предупреждений не превышает 3х, то процедура оповещения о предупреждении, иначе процедура блокировки пользователя
				if($alertscount <=3){
					//отправляем оповещение от лица администратора
    				sending($id, $iduser, 'ПРЕДУПРЕЖДЕНИЕ', 'Вам было выдано предупреждение', $sql, "ОПОВЕЩЕНИЕ");
					//запрашиваем идентификатор сообщения
					$select_mes = $sql->query("SELECT `id_message` FROM `messages` WHERE `id_user_from` = '$id' AND `id_user_to` = '$iduser' AND `sended_at` = '$date'");
					$res_mes = $select_mes->fetch_array();
					$idopov = $res_mes['id_message'];
					$sql->query("INSERT INTO `history`(`id_admin`, `id_report`, `decision`, `added_at`) VALUES ('$id','$idmes','Выдал предупреждение','$date')");
					$sql->query("UPDATE `report` SET `status`='ПРЕДУПРЕЖДЕНИЕ' WHERE `id_report` = '$idmes'");

				}
				else{
					//процесс блокировки пользователя
					$sql->query("UPDATE `users_status` SET `status`='BAN' WHERE `id_user`='$iduser'");
					$sql->query("INSERT INTO `history`(`id_admin`, `id_report`, `decision`, `added_at`) VALUES ('$id','$idmes','Заблокировал','$date')");
					$sql->query("UPDATE `report` SET `status`='БАН' WHERE `id_report` = '$idmes'");

					//игнорируем все новые жалобы на заблокированного пользователя
					
					//находим новые жалобы на пользователя
					$select_rep_to_ignore = $sql->query("SELECT `users`.`id_user`, `report`.`id_report`, `report`.`status` FROM `users` JOIN `messages` ON `messages`.`id_user_from` = `users`.`id_user` JOIN `report` ON `report`.`id_message` = `messages`.`id_message` WHERE `report`.`status` = 'НОВАЯ' AND `id_user` = '$iduser'");
					$i = 0;
					//игнорируем найденный жалобы
					while($res_rep_to_ignore[$i] = $select_rep_to_ignore->fetch_array()){
						$idrep = $res_rep_to_ignore[$i]['id_report'];
						$sql->query("UPDATE `report` SET `status`='ИГНОР' WHERE `id_report` = '$idrep'");
						$i++;
					}
				}
			}
			//если бан, то процедура блокировки пользователя
			else if ($do == "ban"){
				//процесс блокировки пользователя
				$select_user = $sql->query("SELECT `users`.`id_user`FROM `users` JOIN `messages` ON `messages`.`id_user_from` = `users`.`id_user` JOIN `report` ON `report`.`id_message` = `messages`.`id_message`WHERE `report`.`id_report` = '$idmes'");
				$res_user=$select_user->fetch_array();
				$iduser = $res_user['id_user'];

				$sql->query("UPDATE `users_status` SET `status` = 'BAN' WHERE `id_user` = '$iduser'");
				$sql->query("INSERT INTO `history`(`id_admin`, `id_report`, `decision`, `added_at`) VALUES ('$id','$idmes','Заблокировал','$date')");
				$sql->query("UPDATE `report` SET `status`='БАН' WHERE `id_report` = '$idmes'");
				
				//удаляем все новые жалоба на заблокированного пользователя
					
				//находим новые жалобы на пользователя
				$select_rep_to_ignore = $sql->query("SELECT `users`.`id_user`, `report`.`id_report`, `report`.`status` FROM `users` JOIN `messages` ON `messages`.`id_user_from` = `users`.`id_user` JOIN `report` ON `report`.`id_message` = `messages`.`id_message` WHERE `report`.`status` = 'НОВАЯ' AND `id_user` = '$iduser'");
					$i = 0;
				//игнорируем найденный жалобы
				while($res_rep_to_ignore[$i] = $select_rep_to_ignore->fetch_array()){
					$idrep = $res_rep_to_ignore[$i]['id_report'];
					$sql->query("UPDATE `report` SET `status`='ИГНОР' WHERE `id_report` = '$idrep'");
					$i++;
				}
				
				
				

			}
		}

		header("location: reports.php");
		exit();

	}
	header("location: ../main.php");
	exit();
}
?>