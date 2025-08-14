<?php
include "settings/config.php";
include "settings/damirigma.php";
if(!empty($_SESSION['id'])){
	header("location: main.php");
	exit();
}


$check = 0;
$ban = 0;
if(isset($_POST['btn'])){
	//если вводимые данные пустые, то чек 1
	if(empty($_POST['login']) || empty($_POST['password'])){
		$check = 1;
	}
	//в противном случае проверяем дальше
	else{

		//заключаем в переменные в криптографическую соль для защиты пароля
		$pw = damirigma(strip_tags($_POST['login']),strip_tags($_POST['password']));

		//заключаем введенный логин в переменную
		$login = strip_tags($_POST['login']);

		//отправляем запрос к базе данных на наличие такого пользователя
		$select = $sql->query("SELECT * FROM `users` WHERE `login` = '$login'");
		$res = $select->fetch_array();
		if(!empty($res['id_user'])){

			//если логин и пароли совпали то задаем переменные сессии 
			if($res['login']==$login && $res['password']==$pw){


				//запрос данных для начала сессии
				$select = $sql->query("
					SELECT `users`.`id_user`,`users`.`login`,`users_role`.`role`, `users_status`.`status`
					FROM `users` 
					JOIN `users_role` ON `users_role`.`id_user` = `users`.`id_user`
					JOIN `users_info` ON `users_info`.`id_user` = `users`.`id_user`
					JOIN `users_status` ON `users_status`.`id_user` = `users`.`id_user`
					WHERE `users`.`login` = '$login';
				");


				//если данные есть, заполняем переменные сессии
				$res = $select->fetch_array();
				if(!empty($res)){
					if($res['status']=='OK'){
						authentication($res['id_user'], strip_tags($_POST['password']), $sql);
						$_SESSION['id'] = $res['id_user'];
						$_SESSION['login'] = $res['login'];
						getFIO($sql);
						$_SESSION['role'] = $res['role'];
						acceptingRelation($sql);
						updateUsersAES($_SESSION['id'], strip_tags($_POST['password']), $sql, $timeline_personal_AES);
						header("location: main.php");
						exit();
					}
					else{
						$ban = 1;
					}
					
				}
			}
			else{
				$check = 1;
			}
		}
		else{
			$check = 1;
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
	<link rel="stylesheet" type="text/css" href="style/auth.css">
	<link rel="stylesheet" type="text/css" href="style/logo.css">
	<link rel="icon" type="image/png" href="img/logo.png">
	<title>Авторизация</title>
</head>
<body>
	<?
		if($check == 1){
			echo '
				<div class="alert">
					<p class="form-p">Неверный логин или пароль</p>
				</div>
			';
		}
		else if($ban==1){
			echo '
				<div class="alert">
					<p class="form-p">Пользователь заблокирован</p>
				</div>
			';
		}

	?>
	
	<form class="form" action="" method="post">
		<div class="logotype"></div>
		<p class="form-p">Логин</p>
		<input type="text" name="login" class="form-input">	
		<p class="form-p">Пароль</p>
		<input type="password" name="password" class="form-input">
		<div class="form-panel">
			<a href="signup.php" class="form-a">Создать аккаунт</a>
			<input type="submit" name="btn" class="form-btn" value="Вход">
		</div>
		
	</form>

</body>
</html>