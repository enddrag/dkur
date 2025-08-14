<?php
include "../settings/config.php";
include "../settings/damirigma.php";
if(!isset($_SESSION['id'])){
	header("location: ../signin.php");
	exit();
}

$id=$_SESSION['id'];
$login = $_SESSION['login'];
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

if($_SESSION['role']!="moderator"){
	header("location: ../main.php");
	exit();
}
if(empty($_GET['id_admin'])){
	header("location: ../main.php");
	exit();
}
else{
	$idadmin = strip_tags($_GET['id_admin']);
}



//запрос в базу данных на информацию об админе
$select_admin = $sql->query("SELECT `users`.`id_user`, `users`.`login`, `users_role`.`role`, `users_info`.`lname`, `users_info`.`fname`, `users_info`.`mname` FROM `users` JOIN `users_info` ON `users_info`.`id_user` = `users`.`id_user` JOIN `users_role` ON `users_role`.`id_user` = `users`.`id_user` WHERE `users`.`id_user` = '$idadmin'");
$res_admin = $select_admin->fetch_array();
if(empty($res_admin['id_user'])){
	header("location: ../main.php");
	exit();
}
$timeID = $res_admin['id_user'];
$FIO = takeFIO($timeID, $sql, $type=true);
$res_admin['lname'] = $FIO[0];
$res_admin['fname'] = $FIO[1];
$res_admin['mname'] = $FIO[2];

//запрос в базу данных на историю деятельности администратора
$select_history = $sql->query("SELECT * FROM `history` WHERE `id_admin` = '$idadmin'");
$i=0;
while($res_history[$i] = $select_history->fetch_array())$i++;


?>

<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" type="text/css" href="../style/main.css">
	<link rel="stylesheet" type="text/css" href="../style/mail.css">
	<link rel="stylesheet" type="text/css" href="../style/logo.css">
	<title>Журнал действий <?=$res_admin['login']?></title>
	<script type="text/javascript" src="../scripts/jquery/jquery.min.js"></script>
	<script type="text/javascript">
		previousWidth = $(window).width();
		$(document).ready(function(){
			//динамическое меню
			$(window).on('resize',function(){
				if ($(window).width() != previousWidth && $(window).width() > 1083){
					$("#flexmenu-item").css("display","none");
				}
				previousWidth = $(window).width();
			});

			$("#flexmenu").click(function(){$("#flexmenu-item").slideToggle(200)});
			$("#closemenu").click(function(){$("#flexmenu-item").slideToggle(200)});

			//перезагрузка сайта
			$("#reset").click(function(){
				window.location.reload();
			});
		});
	</script>
</head>
<body class="fl-row">
		<div class="left-panel border-right fl-column">
			<a class="fl-row logo" href="../main.php"><div class="logotype"></div><div class="name"><?=$login?></div></a>
			<div class="menu fl-column">
				<?
					if(!empty($_GET['f']) && strip_tags($_GET['f'])=="a"){
						echo '
						<a class="menu-item name settings-item fl-centre-left fl-column" href="admins.php">назад</a>
						';
					}
					else if(!empty($_GET['f']) && strip_tags($_GET['f'])=="h"){
						echo '
						<a class="menu-item name settings-item fl-centre-left fl-column" href="history.php">назад</a>
						';
					}
					else{
						echo '
						<a class="menu-item name settings-item fl-centre-left fl-column" href="../main.php">назад</a>
						';
					}
				?>	
			</div>
			<div class="settings fl-row fl-centre">
				<a class="name settings-item fl-row	fl-centre" href="../main/settings.php"><img src="../img/settings.png" class="settings-img">настройки </a>
			</div>
		</div>
		<div class="right-panel fl-column fl-around">
			<div class="right-panel-more border fl-row fl-centre" id="flexmenu">
				<img src="../img/more.png" class="more-img">
			</div>
			<div class="right-panel-more fl-column fl-around border" id="flexmenu-item">
				<a class="fl-row logo" href="../main.php"><div class="logotype"></div><div class="name"><?=$login?></div></a>
				<div class="menu fl-column">
					<?
						if(!empty($_GET['f']) && strip_tags($_GET['f'])=="a"){
							echo '
							<a class="menu-item name settings-item fl-centre-left fl-column" href="admins.php">назад</a>
							';
						}
						else if(!empty($_GET['f']) && strip_tags($_GET['f'])=="h"){
							echo '
							<a class="menu-item name settings-item fl-centre-left fl-column" href="history.php">назад</a>
							';
						}
						else{
							echo '
							<a class="menu-item name settings-item fl-centre-left fl-column" href="../main.php">назад</a>
						'	;
						}
					?>	
				</div>
				<div class="settings fl-row fl-centre">
					<a class="name settings-item fl-row	fl-centre" href="../main/settings.php"><img src="../img/settings.png" class="settings-img">настройки </a>
					<img src="../img/x.png" class="settings-img" id="closemenu">
				</div>
			</div>
			<div class="admin-info fl-column fl-between">
				<?
					if($res_admin['role']=="admin"){
						echo '
					<p class="admin-name">Администратор:</p>
						';
					}
					else{
						echo '
					<p class="admin-name">EX-Администратор:</p>
						';
					}
				?>
				
				<p class="admin-name">Логин: <?=$res_admin['login']?></p>
				<p class="admin-name">ФИО: <?=$res_admin['lname']?> <?=$res_admin['fname']?> <?=$res_admin['mname']?> </p>
			</div>
			
			<?
				if(count($res_history)>1){
					echo'
			<div class="list border">
				<form class="list-header fl-row fl-around text" action="" method="post">
					<div class="list-header-item fl-row fl-centre fl-between">
						<p class="message-item third">
							ID
						</p>	
						<p class="message-item third third-long">
							ID rep
						</p>
						<p class="message-item second">
							Действие
						</p>
					</div>
					<div class="submit border leftitem reset" id = "reset"></div>
				</form>
					';
				
					//выводим все сообщения из запроса
					for($j=0;$j<count($res_history)-1;$j++){
						echo'
				<a class="message fl-row text border" href="reports/message.php?admin='.$res_history[$j]['id_admin'].'&mes='.$res_history[$j]['id_report'].'&f=a">
					<div class="messages list-item fl-row fl-between">
						<p class="message-item third">
							'.$res_history[$j]['id_history'].'
						</p>	
						<p class="message-item third third-long">
							'.$res_history[$j]['id_report'].'
						</p>
						<p class="message-item second second-long">
							'.$res_history[$j]['decision'].'
						</p>
					</div>
					<p class="message-item left">'.date('d M H:i',strtotime($res_history[$j]['added_at'])).'</p>
				</a>
						';
					}

				echo'
			</div>
				';
				}
				else{
					echo '<div class="list-header fl-row fl-centre text">Активности нет нет...</div>';
				}
				
			?>
		</div>
</body>
</html>