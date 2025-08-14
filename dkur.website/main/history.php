<?php
include "../settings/config.php";
include "../settings/damirigma.php";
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


if($_SESSION['role']!="moderator"){
	header("location: ../main.php");
	exit();
}


//запрос в базу данных на историю деятельности администраторов
$select_history = $sql->query("SELECT * FROM `history` ORDER BY `history`.`id_history` DESC");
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
	<link rel="icon" type="image/png" href="../img/logo.png">
	<title>Журнал действий</title>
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

			//поисковая система
			$("#search_btn").click(function(){
				//если в input имеет не пустое значение то ищем совпадение
				if($("#search").val() !=''){
					$(".message").each(function	(){
						if($('.messages .f', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()) != -1 || $('.messages .s', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()) != -1){
							//если совпадение найдено, то элемент видимый
							$(this).css("display","flex");

							//если совпадение в первом классе то подчеркиваем внутри первого класса
							if($('.messages .f', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()) != -1){
								$('.messages .f', this).html(makring($('.messages .f', this).text().trim(),$('.messages .f', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()),$("#search").val().length));

							}
							//в противном случае подчеркивание убираем
							else{
								$('.messages .f', this).html($('.messages .f', this).text());
							}

							//если совпадение во втором классе то подчеркиваем внутри второго класса
							if($('.messages .s', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()) != -1){
								$('.messages .s', this).html(makring($('.messages .s', this).text().trim(),$('.messages .s', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()),$("#search").val().length));
							}
							//в противном случае подчеркивание убираем
							else{
								$('.messages .s', this).html($('.messages .s', this).text());
							}
						}
						else{
							//совпадение не найдено, то элемент невидимый и убираем маркировки, если они есть
							$(this).css("display", "none");
							$('.messages .f', this).html($('.messages .f', this).text());
							$('.messages .s', this).html($('.messages .s', this).text());
							
						}
					});
				}
				//если input пустой, то отображаем все элементы и убираем маркировки, если они есть
				else{
					$(".message").each(function	(){
						$(this).css("display","flex");
						$('.messages .f', this).html($('.messages .f', this).text());
						$('.messages .s', this).html($('.messages .s', this).text());
					});
				}
			});

			//подкрашивание найденных символов
			//берем строку, позицию найденных символов и длину этих символов
			function makring(str, p, l){
				//добавляем тег mark к найденным символам
				return str.slice(0,p)+'<mark>'+str.slice(p,p+l)+'</mark>'+str.slice(p+l);
			}
		});
	</script>
</head>
<body class="fl-row">
		<div class="left-panel border-right fl-column">
			<a class="fl-row logo" href="../main.php"><div class="logotype"></div><div class="name"><?=$_SESSION['login']?></div></a>
			<div class="menu fl-column">
				<a class="menu-item name settings-item fl-centre-left fl-column" href="../main.php">назад</a>
			</div>
			<div class="settings fl-row fl-centre">
				<a class="name settings-item fl-row	fl-centre" href="settings.php"><img src="../img/settings.png" class="settings-img">настройки </a>
			</div>
		</div>
		<div class="right-panel fl-column fl-around">
			<div class="searching-panel fl-row">
				<input type="text" class="panel-input" name="search" id="search">
				<input type="submit" name="btn" class="btn fl-centre fl-column border smallbtn" value="поиск" id="search_btn">
			</div>
			<div class="right-panel-more border fl-row fl-centre" id="flexmenu">
				<img src="../img/more.png" class="more-img">
			</div>
			<div class="right-panel-more fl-column fl-around border" id="flexmenu-item">
				<a class="fl-row logo" href="../main.php"><div class="logotype"></div><div class="name"><?=$_SESSION['login']?></div></a>
				<div class="menu fl-column">
					<a class="menu-item name settings-item fl-centre-left fl-column" href="../main.php">назад</a>
				</div>
				<div class="settings fl-row fl-centre">
					<a class="name settings-item fl-row	fl-centre" href="settings.php"><img src="../img/settings.png" class="settings-img">настройки </a>
					<img src="../img/x.png" class="settings-img" id="closemenu">
				</div>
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
							Admin:
						</p>
						<p class="message-item second">
							Действие:
						</p>
					</div>
					<div class="submit border leftitem reset" id = "reset"></div>
				</form>
					';
				
					//выводим все сообщения из запроса
					for($j=0;$j<count($res_history)-1;$j++){
						$idadmin = $res_history[$j]['id_admin'];
						$select_login_admin = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idadmin'");
						$res_login_admin = $select_login_admin->fetch_array();
						echo'
				<div class="message fl-row text border">
					<div class="messages list-item fl-row fl-between">
						<p class="message-item third">
							'.$res_history[$j]['id_history'].'
						</p>	
						<a class="message-item third third-long" href="reports/message.php?admin='.$res_history[$j]['id_admin'].'&mes='.$res_history[$j]['id_report'].'&f=h">
							'.$res_history[$j]['id_report'].'
						</a>	
						<a class="message-item second f" href="admin.php?id_admin='.$res_history[$j]['id_admin'].'&f=h">
							'.$res_login_admin['login'].'
						</a>
						<p class="message-item second s">
							'.$res_history[$j]['decision'].'
						</p>
					</div>
					<p class="message-item left">'.date('d M H:i',strtotime($res_history[$j]['added_at'])).'</p>
				</div>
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