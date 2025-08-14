<?php
include "../settings/config.php";
if(!isset($_SESSION['id'])){
	header("location: ../signin.php");
	exit();
}
//задаем переменную для показания ошибок
$alert="";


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

//если нажата кнопка, то действуем дальше
if(isset($_POST['btn'])){
	//берем данные с формы
	if(!empty($_GET['send_to'])){
		$to = strip_tags($_GET['send_to']);
		unset($_GET['send_to']);
	}
	else{
		$to = strip_tags($_POST['to']);
	}
	$sub = strip_tags($_POST['subject']);
	$mes = strip_tags($_POST['message']);

	//если данные не пустые
	if(!empty($to) && !empty($sub) &&!empty($mes)){

		//находим пользователя, которому мы хотели отправить сообщение
		$select_to = $sql->query("SELECT `id_user` FROM `users` WHERE `login` = '$to'");
		$res_to = $select_to->fetch_array();
		
		//если пользователя не нашли, то ошибка
		if(empty($res_to['id_user']))$alert = "Такой пользователь не найден";
		// если пользователя нашли, то отправляем сообщение
		else{
			$idto = $res_to['id_user'];
			$id = $_SESSION['id'];
			sending($id, $idto, $sub, $mes, $sql);
			header("location: ../main.php");
			exit();
		}
	}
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
	<title>Отправка сообщения</title>
	<script type="text/javascript" src="../scripts/jquery/jquery.min.js"></script>
	<script type="text/javascript">
		$(document).ready(function(){
			// при загрузке страницы, деактивируем кнопку
			$("#btn").attr("type","button");
			$("#btn").css("background-color","#AED5EC");

			//если меняется значение инпутов, то проверяем на то, чтобы все инпуты были не пустыми. Если ИСТИНА, то активируем кнопку
			$("#check1").change(function(){
				if($("#check1").val() != "" && $("#check2").val() != "" && $("#check3").val() != ""){
					$("#btn").attr("type","submit");
					$("#btn").css("background-color","#1FAEFF");
				}
				else{
					$("#btn").attr("type","button");
					$("#btn").css("background-color","#AED5EC");
				}
			});
			$("#check2").change(function(){
				if($("#check1").val() != "" && $("#check2").val() != "" && $("#check3").val() != ""){
					$("#btn").attr("type","submit");
					$("#btn").css("background-color","#1FAEFF");
				}
				else{
					$("#btn").attr("type","button");
					$("#btn").css("background-color","#AED5EC");
				}
			});
			$("#check3").change(function(){
				if($("#check1").val() != "" && $("#check2").val() != "" && $("#check3").val() != ""){
					$("#btn").attr("type","submit");
					$("#btn").css("background-color","#1FAEFF");
				}
				else{
					$("#btn").attr("type","button");
					$("#btn").css("background-color","#AED5EC");
				}
			});


			//предотвращение спама сообщения
			var count = 0;
			
			//при нажатии на кнопку отправить, сначала проверим, что ее тип является submit.
			$("#btn").click(function(){
				//если нажатый input является submit, то счетчик count++
				if($("#btn").attr("type")=="submit"){
					count++;
				}
				//если count>1 то кнопка становится снова нерабочей
				if(count>1){
					$("#btn").attr("type","button");
				}
			});
		});
	</script>
</head>
<body>
	<?
	if($alert!=""){
		echo '
		<div class="alert"> 
			<p class="alert-p">'.$alert.'</p>
		</div>
		';
		$alert="";
	}

	?>
	
	<form class="form-mail" action="" method="post">
		<a class="alerts" href="../main.php">назад</a>
		<div class="form-adress">
			<p class="form-p">От кого:</p>
			<p class="form-input adress"><?=$_SESSION['login']?></p>
		</div>
		<div class="form-adress">
			<p class="form-p">Кому:</p>
		<?
				if(!empty($_GET['send_to'])){
					echo '
			<p class="form-input adress">'.$_GET['send_to'].'</p>
					';
				}
				else{
					echo '
			<input type="text" name="to" class="form-input adress" id="check">
					';
				}
		?>
		</div>
		<div class="form-message">
			<p class="form-p">Тема сообщения:</p>
			<input type="text" name="subject" class="form-input subject" id="check1">
			<p class="form-p">Сообщение:</p>
			<textarea class="form-input message" name="message" id="check2"></textarea>
		</div>
		<div class="panel">
			<input type="submit" name="btn" value="отправить" class="btn-1" id="btn">
		</div>
	</form>
</body>
</html>