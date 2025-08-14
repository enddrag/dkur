<?
include "../../settings/config.php";
if(!isset($_SESSION['id'])){
	header("location: ../../signin.php");
	exit();
}

$id=$_SESSION['id'];

//проверяем на блокировку
$select_ban = $sql->query("SELECT * FROM `users_status` WHERE `status` = 'BAN' AND `id_user` = '$id'");
$res_ban=$select_ban->fetch_array();
if(!empty($res_ban['id_user'])){
	header('location: ../../settings/exit.php');
	exit();
}
//проверяем на изменение статуса
$select_role = $sql->query("SELECT * FROM `users_role` WHERE `id_user` = '$id'");
$res_role=$select_role->fetch_array();
if(!empty($res_role['id_user'])){
	$_SESSION['role'] = $res_role['role'];
}

if($_SESSION['role']=="user"){
	header("location: ../../main.php");
	exit();
}



//заключаем переменную GET в переменную
$idrep = strip_tags($_GET['mes']);

//отправляем запрос в базу данных с нашим идентификатором жалобы
$select_reports = $sql->query("SELECT `report`.`id_report`, `messages`.`id_message`,`messages`.`id_user_to`, `messages`.`id_user_from`, `messages`.`subject`, `messages`.`message`, `users`.`login` as `from`, `report`.`status`, `report`.`reported_at`, `users_alert`.`alerts` FROM `report` JOIN `messages` ON `report`.`id_message` = `messages`.`id_message` JOIN `users` ON `users`.`id_user` = `messages`.`id_user_from` JOIN `users_alert` ON `users`.`id_user` = `users_alert`.`id_user` WHERE `id_report` = '$idrep'");
$res_reports = $select_reports->fetch_array();

//если такая жалоба не найдена, то выход
if(empty($res_reports['id_report'])){
	header("location: ../reports.php");
	exit();
}
$idmes = $res_reports['id_message'];
$select_reports = $sql->query("SELECT `users`.`login` as `to` FROM `users` JOIN `messages` ON `messages`.`id_user_to` = `users`.`id_user` WHERE `messages`.`id_message` = '$idmes'");
$res = $select_reports->fetch_array();
$res_reports['to'] = $res['to'];

//расшифровываем сообщение
$res_reports = decryptReport($res_reports, $sql);


?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" type="text/css" href="../../style/messages.css">
	<link rel="stylesheet" type="text/css" href="../../style/main.css">
	<title>Репорт № <?=$idrep?></title>
</head>
<body>
	<div class="form-mail">
		<?
			if(!empty($_GET['f']) && strip_tags($_GET['f'])=="a" && !empty($_GET['admin'])) {
				echo '
				<a class="alerts" href="../admin.php?id_admin='.strip_tags($_GET['admin']).'&f=a">назад</a>
				';
			}
			else if(!empty($_GET['f']) && strip_tags($_GET['f'])=="h"){
				echo '
				<a class="alerts" href="../history.php">назад</a>
				';
			}
			else{
			echo '
				<a class="alerts" href="../reports.php">назад</a>
			'	;
			}
		?>
		<div class="form-adress">
			<p class="form-p">От кого:</p>
			<p class="form-input adress show"><?=$res_reports['from']?></p>
		</div>
		<div class="form-adress">
			<p class="form-p">Кому:</p>
			<p class="form-input adress show"><?=$res_reports['to']?></p>
		</div>
		<div class="form-message">
			<p class="form-p">Тема сообщения:</p>
			<p class="form-input subject show"><?=$res_reports['subject']?></p>
			<p class="form-p">Сообщение:</p>
			<textarea class="form-input message showm" disabled><?=$res_reports['message']?></textarea>
		</div>
		<div class="panel">
			<?
			if($res_reports['status']=="НОВАЯ"){
				if($res_reports['alerts']>=3){
						echo '
			<a href = "../addreport.php?message='.$idrep.'&do=ban" class="btn-1 red btnlist">Забанить</a>
			<a href = "../addreport.php?message='.$idrep.'&do=ignore" class="btn-1 blue btnlist" >Игнор</a>
				';
					}
					else{
						echo'
			<p class="alerts">'.$res_reports['alerts'].'/3</p>
			<a href = "../addreport.php?message='.$idrep.'&do=alert" class="btn-1 orange btnlist">Предупреждение</a>
			<a href = "../addreport.php?message='.$idrep.'&do=ignore" class="btn-1 blue btnlist" >Игнор</a>
						';
					}

			}
				
			?>
			
		</div>
	</div>
</body>
</html>