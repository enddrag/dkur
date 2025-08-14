<?php
include "settings/config.php";
include "settings/damirigma.php";
if(!isset($_SESSION['id'])){
	header("location: signin.php");
	exit();
}
$id = $_SESSION['id'];

//проверяем на блокировку
$select_ban = $sql->query("SELECT * FROM `users_status` WHERE `status` = 'BAN' AND `id_user` = '$id'");
$res_ban=$select_ban->fetch_array();
if(!empty($res_ban['id_user'])){
	header('location: settings/exit.php');
	exit();
}

//проверяем на изменение статуса
$select_role = $sql->query("SELECT * FROM `users_role` WHERE `id_user` = '$id'");
$res_role=$select_role->fetch_array();
if(!empty($res_role['id_user'])){
	$_SESSION['role'] = $res_role['role'];
}





//отправим запрос в базу данных для выявления удаленных и архивированных сообщений
$select_del = $sql->query("SELECT `messages`.`id_message` FROM `messages` JOIN `messages_deleted` ON `messages`.`id_message` = `messages_deleted`.`id_message` WHERE `id_user` = '$id'");
$i=0;
while($res_del[$i]=$select_del->fetch_array())$i++;

$select_arch = $sql->query("SELECT `messages`.`id_message` FROM `messages` JOIN `messages_archive` ON `messages`.`id_message` = `messages_archive`.`id_message` WHERE `id_user` = '$id'");
$i=0;
while($res_arch[$i]=$select_arch->fetch_array())$i++;





//фильтр сообщений не пуст, то выводим письма согласно фильтру
if(!empty($_GET['list'])){
	$get = strip_tags($_GET['list']);
	if($get == "all"){
		//делаем запрос в базу данных для вывода всех сообщений
		$select_mes = $sql->query("SELECT * FROM `messages` JOIN `messages_status` ON `messages`.`id_message` = `messages_status`.`id_message`  WHERE `id_user_from` = '$id' OR `id_user_to` = '$id'  ORDER BY `messages`.`id_message` DESC");
		$i=0;
		while($res_mes[$i] = $select_mes->fetch_array()){

			//переменная для проверки на наличие оповещения
			$iduserfrom = $res_mes[$i]['id_user_from'];


			//заполняем массив данными из базы данных
			if($res_mes[$i]['id_user_from'] != $_SESSION['id']){
				$idfrom = $res_mes[$i]['id_user_from'];
				$select_from = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idfrom'");
				$res_from = $select_from->fetch_array();
				$res_mes[$i]['id_user_from'] = $res_from['login'];
			}
			else{
				$idto = $res_mes[$i]['id_user_to'];
				$select_to = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idto'");
				$res_to = $select_to->fetch_array();
				$res_mes[$i]['id_user_from'] = $res_to['login'];
			}


			//делаем проверку на совпадение
			//если сообщение архивировано, то письмо удаляется
			//если письмо - уведомление, отправленное данным пользователем, то письмо удаляется
			//если письмо удалено у пользователя, то оно удаляется
			$checkarch = 0;
			$checkdel = 0;
			$checkalert = 0;
			if(count($res_arch)>0)for($j=0;$j<count($res_arch)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_arch[$j]['id_message']){$checkarch=1; break;}
			}
			if(count($res_del)>1)for($j=0;$j<count($res_del)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_del[$j]['id_message']){$checkdel=1; break;}
			}
			if($iduserfrom == $id && $res_mes[$i]['status'] == "ОПОВЕЩЕНИЕ"){$checkalert=1;} 

			if($checkarch == 1 || $checkdel	== 1 || $checkalert	== 1){
				unset($res_mes[$i]);
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
			} 
			else{
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
				$i++;
			}


		}
	}
	else if($get == "income"){
		//делаем запрос в базу данных для вывода всех сообщений
		$select_mes = $sql->query("SELECT * FROM `messages` JOIN `messages_status` ON `messages`.`id_message` = `messages_status`.`id_message`  WHERE `id_user_to` = '$id'  ORDER BY `messages`.`id_message` DESC");
		$i=0;
		while($res_mes[$i] = $select_mes->fetch_array()){

			//переменная для проверки на наличие оповещения
			$iduserfrom = $res_mes[$i]['id_user_from'];

			//заполняем массив данными из базы данных
			$idfrom = $res_mes[$i]['id_user_from'];
			$select_from = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idfrom'");
			$res_from = $select_from->fetch_array();
			$res_mes[$i]['id_user_from'] = $res_from['login'];



			//делаем проверку на совпадение
			//если сообщение архивировано, то письмо удаляется
			//если письмо - уведомление, отправленное данным пользователем, то письмо удаляется
			//если письмо удалено у пользователя, то оно удаляется
			$checkarch = 0;
			$checkdel = 0;
			$checkalert = 0;
			if(count($res_arch)>0)for($j=0;$j<count($res_arch)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_arch[$j]['id_message']){$checkarch=1; break;}
			}
			if(count($res_del)>1)for($j=0;$j<count($res_del)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_del[$j]['id_message']){$checkdel=1; break;}
			}
			if($iduserfrom == $id && $res_mes[$i]['status'] == "ОПОВЕЩЕНИЕ"){$checkalert=1;} 

			if($checkarch == 1 || $checkdel	== 1 || $checkalert	== 1){
				unset($res_mes[$i]);
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
			} 
			else{
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
				$i++;
			}


		}
	}
	else if($get == "outcome"){
		//делаем запрос в базу данных для вывода всех сообщений
		$select_mes = $sql->query("SELECT * FROM `messages` JOIN `messages_status` ON `messages`.`id_message` = `messages_status`.`id_message`  WHERE `id_user_from` = '$id'  ORDER BY `messages`.`id_message` DESC");
		$i=0;
		while($res_mes[$i] = $select_mes->fetch_array()){

			//переменная для проверки на наличие оповещения
			$iduserfrom = $res_mes[$i]['id_user_from'];


			//заполняем массив данными из базы данных
			$idto = $res_mes[$i]['id_user_to'];
			$select_to = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idto'");
			$res_to = $select_to->fetch_array();
			$res_mes[$i]['id_user_from'] = $res_to['login'];


			//делаем проверку на совпадение
			//если сообщение архивировано, то письмо удаляется
			//если письмо - уведомление, отправленное данным пользователем, то письмо удаляется
			//если письмо удалено у пользователя, то оно удаляется
			$checkarch = 0;
			$checkdel = 0;
			$checkalert = 0;
			if(count($res_arch)>0)for($j=0;$j<count($res_arch)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_arch[$j]['id_message']){$checkarch=1; break;}
			}
			if(count($res_del)>1)for($j=0;$j<count($res_del)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_del[$j]['id_message']){$checkdel=1; break;}
			}
			if($iduserfrom == $id && $res_mes[$i]['status'] == "ОПОВЕЩЕНИЕ"){$checkalert=1;} 

			if($checkarch == 1 || $checkdel	== 1 || $checkalert	== 1){
				unset($res_mes[$i]);
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
			} 
			else{
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
				$i++;
			}


		}
	}
	else if($get == "archived"){
		//делаем запрос в базу данных для вывода всех сообщений
		$select_mes = $sql->query("SELECT * FROM `messages` JOIN `messages_status` ON `messages`.`id_message` = `messages_status`.`id_message`  WHERE `id_user_from` = '$id' OR `id_user_to` = '$id'  ORDER BY `messages`.`id_message` DESC");
		$i=0;
		while($res_mes[$i] = $select_mes->fetch_array()){

			//переменная для проверки на наличие оповещения
			$iduserfrom = $res_mes[$i]['id_user_from'];

			//заполняем массив данными из базы данных
			if($res_mes[$i]['id_user_from'] != $_SESSION['id']){
				$idfrom = $res_mes[$i]['id_user_from'];
				$select_from = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idfrom'");
				$res_from = $select_from->fetch_array();
				$res_mes[$i]['id_user_from'] = $res_from['login'];
			}
			else{
				$idto = $res_mes[$i]['id_user_to'];
				$select_to = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idto'");
				$res_to = $select_to->fetch_array();
				$res_mes[$i]['id_user_from'] = $res_to['login'];
			}


			//делаем проверку на совпадение
			//если сообщение архивировано, то все хорошо
			//если письмо - уведомление, отправленное данным пользователем, то письмо удаляется
			//если письмо удалено у пользователя, то оно удаляется
			$checkarch = 0;
			$checkdel = 0;
			$checkalert = 0;
			if(count($res_arch)>0)for($j=0;$j<count($res_arch)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_arch[$j]['id_message']){$checkarch=1; break;}
			}
			if(count($res_del)>1)for($j=0;$j<count($res_del)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_del[$j]['id_message']){$checkdel=1; break;}
			}
			if($iduserfrom == $id && $res_mes[$i]['status'] == "ОПОВЕЩЕНИЕ"){$checkalert=1;} 

			if($checkarch == 0 || $checkdel	== 1 || $checkalert	== 1){
				unset($res_mes[$i]);
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
			} 
			else{
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
				$i++;
			}


		}
	}
}
//если фильтр сообщений пуст, то выводим все письма
else{
	//делаем запрос в базу данных для вывода всех сообщений
	$select_mes = $sql->query("SELECT * FROM `messages` JOIN `messages_status` ON `messages`.`id_message` = `messages_status`.`id_message`  WHERE `id_user_from` = '$id' OR `id_user_to` = '$id'  ORDER BY `messages`.`id_message` DESC");
	$i=0;
	while($res_mes[$i] = $select_mes->fetch_array()){

		//переменная для проверки на наличие оповещения
		$iduserfrom = $res_mes[$i]['id_user_from'];


		//заполняем массив данными из базы данных
		//если пользователь не является отправителем
		if($res_mes[$i]['id_user_from'] != $_SESSION['id']){
			$idfrom = $res_mes[$i]['id_user_from'];
			$select_from = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idfrom'");
			$res_from = $select_from->fetch_array();
			$res_mes[$i]['id_user_from'] = $res_from['login'];
		}
		//если пользователь является отправителем
		else{
			$idto = $res_mes[$i]['id_user_to'];
			$select_to = $sql->query("SELECT `login` FROM `users` WHERE `id_user` = '$idto'");
			$res_to = $select_to->fetch_array();
			$res_mes[$i]['id_user_from'] = $res_to['login'];
		}


		//делаем проверку на совпадение
			//если сообщение архивировано, то письмо удаляется
			//если письмо - уведомление, отправленное данным пользователем, то письмо удаляется
			//если письмо удалено у пользователя, то оно удаляется
			$checkarch = 0;
			$checkdel = 0;
			$checkalert = 0;
			if(count($res_arch)>0)for($j=0;$j<count($res_arch)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_arch[$j]['id_message']){$checkarch=1; break;}
			}
			if(count($res_del)>1)for($j=0;$j<count($res_del)-1; $j++){
				if($res_mes[$i]['id_message'] == $res_del[$j]['id_message']){$checkdel=1; break;}
			}
			if($iduserfrom == $id && $res_mes[$i]['status'] == "ОПОВЕЩЕНИЕ"){$checkalert=1;} 

			if($checkarch == 1 || $checkdel	== 1 || $checkalert	== 1){
				unset($res_mes[$i]);
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
			} 
			else{
				$checkdel = 0;
				$checkalert = 0;
				$checkarch = 0;
				$i++;
			}

	}
}

?>

<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="stylesheet" type="text/css" href="style/main.css">
	<link rel="stylesheet" type="text/css" href="style/mail.css">
	<link rel="stylesheet" type="text/css" href="style/logo.css">
	<link rel="icon" type="image/png" href="img/logo.png">
	<title>Главная</title>
	<script type="text/javascript" src="scripts/jquery/jquery.min.js"></script>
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



			//архивирование и удаление писем 

			//если нажата кнопка select-all
			$("#select-all").click(function(){
				//проверка на ненажатые кнопки
				var check = 0;
				if($("#select-all").is(':checked'))check = 1;
				$(".select").each(function(){
					if(!$(this).is(':checked')){
						check = 1
					};
				});
				//если найдена хотя бы одна ненажатая кнопка, то активируются все кнопки
				if(check == 1){
					$(".select").each(function(){
						$(this).prop('checked', true);
					});
				}
				//если все кнопки нажаты, то деактивируются все кнопки
				else{
					$(".select").each(function(){
						$(this).prop('checked', false);
					});
				}
			});

			//если нажата кнопка select
			$(".select").click(function(){

				if(!$(this).is(':checked')){
					//если кнопка select-all была активирована к этому времени, то деактивируется
					if($("#select-all").is(":checked")){
						$("#select-all").prop('checked', false);
					}
				}
				check = 0;
				$(".select").each(function(){
					if(!$(this).is(":checked")){
						check = 1;
						$("#select-all").prop('checked', false);
					}
				});
				if(check == 0){
					$("#select-all").prop('checked', true);
				}
			});

			//если нажата кнопка архивирования или удаления, то:
			//1) формируется массив данных для отправки
			//2) отправляется массив данных на одну из подстраниц для обработки данных
			//3) в случае успеха обновляется страница
			$(".sendarr").click(function(){
				//запись массива идентифиаторов
				let messages = [];
				let i = 0;
				$('.select').each(function(){
					if($(this).is(":checked")){	
						messages[i] = $(this).attr("id");
						i++;
					}

				});
				//если массив не пустой
				if(messages.length>=1){
					//создаем ссылку для ajax	
					let href = "main/";
					href+=$(this).attr("id")+".php";
					$.ajax({
						url: href,
						type: 'POST',
						data: {messages:messages},
						success: function(result){
							window.location.reload();
						}
					});
				}
			});



			//поисковая система
			$("#search_btn").click(function(){
				//если в input имеет не пустое значение то ищем совпадение
				if($("#search").val() !=''){
					$(".message").each(function	(){
						if($('.messages .first', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()) != -1 || $('.messages .second', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()) != -1){
							//если совпадение найдено, то элемент видимый
							$(this).css("display","flex");

							//если совпадение в первом классе то подчеркиваем внутри первого класса
							if($('.messages .first', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()) != -1){
								$('.messages .first', this).html(makring($('.messages .first', this).text().trim(),$('.messages .first', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()),$("#search").val().length));

							}
							//в противном случае подчеркивание убираем
							else{
								$('.messages .first', this).html($('.messages .first', this).text());
							}

							//если совпадение во втором классе то подчеркиваем внутри второго класса
							if($('.messages .second', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()) != -1){
								$('.messages .second', this).html(makring($('.messages .second', this).text().trim(),$('.messages .second', this).text().trim().toLowerCase().search($("#search").val().trim().toLowerCase()),$("#search").val().length));
							}
							//в противном случае подчеркивание убираем
							else{
								$('.messages .second', this).html($('.messages .second', this).text());
							}
						}
						else{
							//совпадение не найдено, то элемент невидимый и убираем маркировки, если они есть
							$(this).css("display", "none");
							$('.messages .first', this).html($('.messages .first', this).text());
							$('.messages .second', this).html($('.messages .second', this).text());
							
						}
					});
				}
				//если input пустой, то отображаем все элементы и убираем маркировки, если они есть
				else{
					$(".message").each(function	(){
						$(this).css("display","flex");
						$('.messages .first', this).html($('.messages .first', this).text());
						$('.messages .second', this).html($('.messages .second', this).text());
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
			<a class="fl-row logo" href="main.php"><div class="logotype"></div><div class="name"><?=$_SESSION['login']?></div></a>
			<a class="btn fl-centre fl-column border" href="main/send.php">написать</a>
			<div class="menu fl-column">
				<a class="menu-item article fl-centre-left fl-column" href="main.php?list=all">Все сообщения</a>
				<a class="menu-item article fl-centre-left fl-column" href="main.php?list=income">Входящие</a>
				<a class="menu-item article fl-centre-left fl-column" href="main.php?list=outcome">Исходящие</a>
				<a class="menu-item article fl-centre-left fl-column" href="main.php?list=archived">Архив</a>
				<? if($_SESSION['role'] == "admin") echo '<a class="menu-item article fl-centre-left fl-column" href="main/reports.php">Жалобы</a>';?>
				<? if($_SESSION['role'] == "moderator") echo '<a class="menu-item article fl-centre-left fl-column" href="main/users.php">Пользователи</a>';?>
				<? if($_SESSION['role'] == "moderator") echo '<a class="menu-item article fl-centre-left fl-column" href="main/admins.php">Администрация</a>';?>
				<? if($_SESSION['role'] == "moderator") echo '<a class="menu-item article fl-centre-left fl-column" href="main/history.php">Журнал</a>';?>
			</div>
			<div class="settings fl-row fl-centre">
				<a class="name settings-item fl-row	fl-centre" href="main/settings.php"><img src="img/settings.png" class="settings-img">настройки </a>
			</div>
		</div>
		<div class="right-panel fl-column fl-around">
			<div class="searching-panel fl-row">
				<input type="text" class="panel-input" name="search" id="search">
				<input type="submit" name="btn" class="btn fl-centre fl-column border smallbtn" value="поиск" id="search_btn">
			</div>
			<div class="right-panel-more border fl-row fl-centre" id="flexmenu">
				<img src="img/more.png" class="more-img">
			</div>
			<div class="right-panel-more fl-column fl-around border" id="flexmenu-item">
				<a class="fl-row logo" href="main.php"><div class="logotype"></div><div class="name"><?=$_SESSION['login']?></div></a>
				<a class="btn fl-centre fl-column border" href="main/send.php">написать</a>
				<div class="menu fl-column">
					<a class="menu-item article fl-centre-left fl-column" href="main.php?list=all">Все сообщения</a>
					<a class="menu-item article fl-centre-left fl-column" href="main.php?list=income">Входящие</a>
					<a class="menu-item article fl-centre-left fl-column" href="main.php?list=outcome">Исходящие</a>
					<a class="menu-item article fl-centre-left fl-column" href="main.php?list=archived">Архив</a>
					<? if($_SESSION['role'] == "admin") echo '<a class="menu-item article fl-centre-left fl-column" href="main/reports.php">Жалобы</a>';?>
					<? if($_SESSION['role'] == "moderator") echo '<a class="menu-item article fl-centre-left fl-column" href="main/users.php">Пользователи</a>';?>
					<? if($_SESSION['role'] == "moderator") echo '<a class="menu-item article fl-centre-left fl-column" href="main/admins.php">Администрация</a>';?>
					<? if($_SESSION['role'] == "moderator") echo '<a class="menu-item article fl-centre-left fl-column" href="main/history.php">Журнал</a>';?>
				</div>
				<div class="settings fl-row fl-centre">
					<a class="name settings-item fl-row	fl-centre" href="main/settings.php"><img src="img/settings.png" class="settings-img">настройки </a>
					<img src="img/x.png" class="settings-img" id="closemenu">
				</div>
			</div>
			<?
				if(count($res_mes)>1){
					$res_mes = decryptItem($res_mes, $sql);
					echo'
			<div class="list border">
				<form class="list-header fl-row fl-around text" action="" method="post">
					<div class="list-header-item fl-row fl-between">
						<div class="all border-right fl-row fl-centre">
							<input	type="checkbox" class="checkbox" name="select-all" id="select-all">
						</div>
						<div class="submit archive sendarr" id="archiving"></div>
						<div class="submit delete sendarr" id="deleting"></div>

					</div>
					<div class="submit border leftitem reset" id="reset"></div>
				</form>
					';
				
					//выводим все сообщения из запроса
					for($j=0;$j<count($res_mes)-1;$j++){
						echo'
					<a class="message fl-row text border"  href="main/message.php?mes='.$res_mes[$j]['id_message'].'">
						<div class="all fl-row fl-centre">
							<input	type="checkbox" class="checkbox select" id="'.$res_mes[$j]['id_message'].'">
						</div>
						<div class="messages fl-row	fl-between">	
							<p class="message-item first">
								'.$res_mes[$j]['id_user_from'].'
								</p>
							<p class="message-item second">
								'.$res_mes[$j]['subject'].'
							</p>
						</div>
						<p class="message-item left">'.date('d M H:i',strtotime($res_mes[$j]['sended_at'])).'</p>
					</a>

						';
					}

				echo'
			</div>
				';
				}
				else{
					echo '<div class="list-header fl-row fl-centre text">ящик пуст...</div>';
				}
				
				?>
		</div>
</body>
</html>