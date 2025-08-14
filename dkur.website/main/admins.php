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





//запрос в базу данных для выведения всех пользователей
$select_users=$sql->query("SELECT `users`.`id_user`, `users`.`login`, `users_role`.`role`, `users_status`.`status`, `users_info`.`lname`, `users_info`.`fname`, `users_info`.`mname` FROM `users` JOIN `users_role` ON `users`.`id_user` = `users_role`.`id_user` JOIN `users_status` ON `users_status`.`id_user` = `users`.`id_user` JOIN `users_info` ON `users_info`.`id_user` = `users`.`id_user` WHERE `users_status`.`status` = 'OK' AND `users_role`.`role` = 'admin' ORDER BY `users`.`id_user` DESC");
$i = 0;
while($res_users[$i] = $select_users->fetch_array()){
	$timeID = $res_users[$i]['id_user'];
	$FIO = takeFIO($timeID, $sql, $type=true);
	$res_users[$i]['lname'] = $FIO[0];
	$res_users[$i]['fname'] = $FIO[1];
	$res_users[$i]['mname'] = $FIO[2];
	$i++;
}

?>

<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="icon" href="../img/logo.png" type="image/png">
	<link rel="stylesheet" type="text/css" href="../style/main.css">
	<link rel="stylesheet" type="text/css" href="../style/mail.css">
	<link rel="stylesheet" type="text/css" href="../style/logo.css">
	<meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
	<title>Администрация</title>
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


			//счетчик
			function check(){
				$.ajax({
					url: 'countings.php',
					datatype: "json",
					success: function(result){
						$("#adm").html("Количество администрации: "+ result.adm);
					}
				});	
			}
			setInterval(check,100);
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
				<a class="name settings-item fl-row	fl-centre" href="../main/settings.php"><img src="../img/settings.png" class="settings-img">настройки </a>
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
					<a class="name settings-item fl-row	fl-centre" href="../main/settings.php"><img src="../img/settings.png" class="settings-img">настройки </a>
					<img src="../img/x.png" class="settings-img" id="closemenu">
				</div>
			</div>
			<div class="admin-info counting counting-first-child" id="adm">
				Количество администрации:
			</div>

			<?
				if(count($res_users)>1){
					echo'
			<div class="list border">
				<form class="list-header fl-row fl-around text" action="" method="post">
					<div class="list-header-item fl-row fl-centre fl-between">
						<p class="message-item third">
							ID
						</p>	
						<p class="message-item second">
							login:
						</p>
						<p class="message-item second">
							ФИО:
						</p>
					</div>
					<div class="submit border leftitem reset" id = "reset"></div>
				</form>
					';
				
					//выводим все сообщения из запроса
					for($j=0;$j<count($res_users)-1;$j++){
						$user_login = $res_users[$j]['login'];
						echo'
				<div class="message fl-row text border">
					<div class="messages list-item fl-row fl-between">
						<p class="message-item third">
							'.$res_users[$j]['id_user'].'
						</p>	
						<p class="message-item second f">
							'.$user_login.'
						</p>
						<p class="message-item second s">
							'.$res_users[$j]['lname'].' '.$res_users[$j]['fname'].' '.$res_users[$j]['mname'].'
						</p>
					</div>
					<a class="message-item left button blue border fl-row fl-centre" href="admin.php?id_admin='.$res_users[$j]['id_user'].'&f=a">ОТЧЕТ</a>
				</div>
						';
					}

				echo'
			</div>
				';
				}
				else{
					echo '<div class="list-header fl-row fl-centre text">Администрации нет...</div>';
				}
				
		?>
		</div>
</body>
</html>