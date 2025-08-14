<?
include "../settings/config.php";
if(!isset($_SESSION['id'])){
	header("location: ../signin.php");
	exit();
}

//заключаем переменные сессии в обычные переменные
$id = $_SESSION['id'];
$idmes = strip_tags($_GET['mes']);
$check = "";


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



//если пользователь попал на страницу случайно, то переносим его обратно на главную страницу
if(empty($_GET['mes'])){
	header("location: ../main.php");
	exit();
}

//находим письмо, которое имеет идентификатор письма и идентификатор пользователя
$select_mes = $sql->query("SELECT * FROM `messages` JOIN `messages_status` ON `messages`.`id_message` = `messages_status`.`id_message`  WHERE `messages`.`id_user_from` = '$id' AND `messages`.`id_message` = '$idmes'");
$res_mes = $select_mes->fetch_array();
//если письмо входящее, то смотрим письмо, которое адресовано нам
if(empty($res_mes['id_message'])){
	$select_mes = $sql->query("SELECT * FROM `messages` JOIN `messages_status` ON `messages`.`id_message` = `messages_status`.`id_message` WHERE `messages`.`id_user_to` = '$id' AND `messages`.`id_message` = '$idmes'");
	$res_mes = $select_mes->fetch_array();
	//если пользователь никакого отношения к письму не имеет, то обнуляем массив данных и направляем на главную страницу
	if(empty($res_mes['id_message'])){
		unset($res_mes);
		header("location: ../main.php");
		exit();
	}
	$check = "in";

}
else{
	$check = "out";
}
if($check != ""){
	//расшифровываем сообщение
	$res_mes = decryptMessage($res_mes, $sql);
	//берем логин отправителя и получателя
	$from = $res_mes['id_user_from'];
	$to = $res_mes['id_user_to'];
	$user_from_select = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$from'");
	$user_to_select = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$to'");
	$from = $user_from_select->fetch_array();
	$to = $user_to_select->fetch_array();
}
?>

<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" type="text/css" href="../style/messages.css">
	<link rel="stylesheet" type="text/css" href="../style/main.css">
	<link rel="icon" type="image/png" href="../img/logo.png">
	<title>Сообщение</title>
</head>
<body>
	<div class="form-mail">
		<a class="alerts" href="../main.php">назад</a>
		<div class="form-adress">
			<p class="form-p">От кого:</p>
			<p class="form-input adress show"><?=$from['login']?></p>
		</div>
		<div class="form-adress">
			<p class="form-p">Кому:</p>
			<p class="form-input adress show"><?=$to['login']?></p>
		</div>
		<div class="form-message">
			<p class="form-p">Тема сообщения:</p>
			<p class="form-input subject show"><?=$res_mes['subject']?></p>
			<p class="form-p">Сообщение:</p>
			<textarea class="form-input message showm" disabled><?=$res_mes['message']?></textarea>
		</div>
		<div class="panel">
		<?
			if($check == "out" || $res_mes['status'] == "ОПОВЕЩЕНИЕ"){
				echo'
			<p class="alerts">'.$res_mes['status'].'</p>
				';
			}
			else if($check == "in" && $res_mes['status'] != "ОПОВЕЩЕНИЕ"){
				//если на этом сообщении жалоба уже есть, то повторно жаловаться уже нельзя
				$select_rep = $sql->query("SELECT * FROM `report` WHERE `id_message` = '$idmes'");
				$res_rep = $select_rep->fetch_array();
				if(empty($res_rep['id_message'])){
					echo'
			<a href = "addreport.php?message='.$res_mes['id_message'].'&do=report" class="btn-1 red">Жалоба</a>
					';
				}
				echo'
			<a href = "send.php?send_to='.$from['login'].' " class="btn-1 blue">Ответить</a>
				';
				$sql->query("UPDATE `messages_status` SET `status`='ПРОЧИТАНО' WHERE `id_message`='$idmes'");
			}
		?>
			
			
		</div>
	</div>
</body>
</html>