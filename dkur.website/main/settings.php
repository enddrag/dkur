<?php
	include "../settings/config.php";
	include "../settings/damirigma.php";
	if(!isset($_SESSION['id'])){
		header("location: ../signin.php");
		exit();
	}

	$id = $_SESSION['id'];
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

	$select=$sql->query("
		SELECT `users`.`id_user`,`users`.`login`,`users`.`password`,`users_info`.`lname`,`users_info`.`fname`,`users_info`.`mname`,`users_contact`.`phone`
		FROM `users` 
		JOIN `users_info` ON `users_info`.`id_user` = `users`.`id_user`
		JOIN `users_contact` ON `users_contact`.`id_user` = `users`.`id_user`
		WHERE `users`.`id_user` = '$id';
	");
	$res=$select->fetch_array();

	$FIO = takeFIO($_SESSION['id'], $sql);
	$res['lname'] = $FIO[0];
	$res['fname'] = $FIO[1];
	$res['mname'] = $FIO[2];

	//переменная-уведомление об ошибках
	$alert="";
	$alerreas="";

	//переменная отслеживание на наличие хотя бы одной ошибки
	$check_errors = 0;

	// если кнопка для смены данных нажата, то проверяем данные
	if(isset($_POST['btn1'])){

		//собираем данные с формы для дальнейшей проверки
		$ch[0] = strip_tags($_POST['lname']);
		$ch[1] = strip_tags($_POST['fname']);
		$ch[2] = strip_tags($_POST['mname']);
		$ch[3] = strip_tags($_POST['login']);
		$ch[4] = strip_tags($_POST['phone']);
		//вводим переменную проверки на достоверность данных
		for($i=0;$i<count($ch)-1;$i++){
			$reason[$i]="";
			$idReas[$i]="";
		}

		//проверка на пустоту некоторых обязательных вводимых данных
		if(!empty($_POST['lname']) && !empty($_POST['fname']) && !empty($_POST['login']) && !empty($_POST['password1'])){

			//проверка пароля на достоверность
			if($res['password']==damirigma($res['login'],strip_tags($_POST['password1']))){

				

				//если вводимый логин не совпадает с изначальным логином, то делаем проверку на индивидуальность логина
				$check_login = 0;
				if($ch[3] != $res['login']){
					$select_eq = $sql->query("SELECT * FROM `users` WHERE `login` = '$ch[3]'");
					$res_eq = $select_eq->fetch_array();
					if(!empty($res_eq['id_user'])){
						$alert = "Такой логин занят";
						$idReas[$i]="error_USER";
					}
					else{
						$check_login = 1;
					}
				}
				else{
					$check_login = 1;
				}



				//если проверка логина прошла успешно, то проверяем остальные данные на достоверность
				if($check_login == 1){

					for($i=0;$i<count($ch);$i++){
						//проверка ФИО
						if($i>=0 && $i<=2){
							//проверяем введенное ФИО
							if($i!=2 || !empty($ch[$i])){
								$check=rus($ch[$i]);
								if($check==1){
									$reason[0]="Только на кириллица";
									$idReas[0]="error_FIO";
									$check_errors = 1;
								}
							}
						}
						

						//проверка Логина
						else if($i==3){
							$login = $ch[$i];
							$checklogin = login($login);	

							//Если логин слишком короткий, то проверка не пройдена
							if(mb_strlen($login)<5 || mb_strlen($login)>15){
								$check_errors = 1;
								$reason[$i]="Логин должен быть от 5 до 15 символов";
								$idReas[$i]="error_MAIL1";
							}
							else if($checklogin	== 0){
								$check_errors =1;
								$reason[$i]="Логин должен содержать только латиницу, цифры, '_' и заглавные буквы";
								$idReas[$i]="error_MAIL2";
							}
						}

						//проверка телефона
						else if($i==4){
							// задаем паттерн для телефона
							$pattern = '/^\+7\(\d{3}\)\d{3}-\d{2}-\d{2}$/';
							if(!preg_match($pattern, $ch[$i]) && $ch[4]!=""){
								$ch[$i] = " ";
							}
							
							$select_phone = $sql->query("SELECT `phone` FROM `users_contact` WHERE `phone` = '$ch[$i]' AND NOT `id_user`='$id'");
							$res_phone = $select_phone->fetch_array();

							if(!empty($res_phone['phone'])){
								$check_errors = 1;
								$reason[$i]='такой телефон уже зарегистрирован';
								$idReas[$i]="error_USER";
							}
						}
					}
					if($check_errors == 0){
						$data = date('Y-m-d H:i:s');
						$p = damirigma($ch[3],strip_tags($_POST['password1']));

						createFIO($id, $ch[0], $ch[1],$ch[2],$sql);
						if($ch[4]!=" ")$sql->query("
							UPDATE `users_contact` SET 
							`phone` = '$ch[4]'
							WHERE `id_user` = '$id';
						");
						$sql->query("
							UPDATE `users` SET
							`login` = '$ch[3]',
							`password` = '$p',
							`edited_at` = '$data'
							WHERE `id_user` = '$id';
						");

						$_SESSION['login'] = $ch[3];
						takeFIO($id, $sql);
						//процедура замены неактуального AES ключа
						updateUsersAES($_SESSION['id'], strip_tags($_POST['password1']), $sql, $timeline_personal_AES);
						header("location: ../main.php");
						exit();
					}
				}
			}
			//если пароли не совпали, то ошибка
			else{
				$alert = "неверный пароль";
			}
		}
		//если есть пустые обязательные данные то ошибка
		else{
			$alert="пустые обязательные данные";
		}
	}
	if(isset($_POST['btn2'])){
		$oldp = strip_tags($_POST['password2']);
		$new1p = strip_tags($_POST['password3']);
		$new2p = strip_tags($_POST['password4']);
		$newp = damirigma($_SESSION['login'],$new1p);
		$data = date('Y-m-d H:i:s');
		if(empty($oldp) || empty($new1p) || empty($new2p)){
			$alert = "пустые обязательные данные";
		}
		else if(damirigma($_SESSION['login'],$oldp) == $res['password']){
			if($new1p != $new2p){
				$alert = "Пароли не совпадают";
				$alerreas="error_PASS";
			}
			else if(strlen($new1p)<7){
				$alert = "Пароли слишком короткие";
				$alerreas="error_PASS";
			}
			else if(mb_strlen($new1p)>32){
				$alert = "Пароли слишком длинные";
				$alerreas="error_PASS";
			}
			else if(!preg_match('/^[0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ,.!?:;\-@\#\$\%\^\&\*\(\)\+\{\}\[\]\|\/\<\>\'\"\`\\\_]+$/', $new1p)){
				$alert = "Недопустимые символы в пароле";
			}
			else if(damirigma($_SESSION['login'],$oldp) == $newp){
				$alert = "Новый пароль должен отличаться от старого";
				$alerreas="error_PASS";
			}
			else{
				$new2p = AESencrypt($_SESSION['key'], $new2p);
				$sql->query("UPDATE `users_has_pass` SET`cry_pass`='$new2p' WHERE `id_user` = '$id'");
				$sql->query("UPDATE `users` SET `password` = '$newp', `edited_at` = '$data' WHERE `id_user` = '$id'");
				//процедура замены неактуального AES ключа
				updateUsersAES($id, strip_tags($_POST['password4']), $sql, $timeline_personal_AES);
				header("location: ../main.php");
				exit();
			}
		}
		else{
			$alert = "Неверный пароль";
		}
	}

?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="icon" type="image/png" href="../img/logo.png">
	<link rel="stylesheet" type="text/css" href="../style/main.css">
	<link rel="stylesheet" type="text/css" href="../style/auth.css">
	<link rel="stylesheet" type="text/css" href="../style/logo.css">
	<script type="text/javascript" src="../scripts/jquery/jquery.min.js"></script>
 	<script type="text/javascript" src="../scripts/jquery/jquery.inputmask.js"></script>
 	<script type="text/javascript">
		$(document).ready(function(){
			/*-------------------Начальные функции и переменные-------------------*/
				//счетчик ошибок
				var check_errors = 0;
				//проверка на пустоту
				var check_emp = false;

				//сразу деактивируем кнопку отправки
				$("#form-btn1").prop('disabled', true);

				//блокируем энтер в форме
				$('#Aform').on('keydown', function(e){
					if(e.key=='Enter'){
						e.preventDefault();
					}
				});
				//переход на следующую вводную
				$('.form-input').on('keydown', function(e){
					if(e.key=='Enter'){
						//находим id поля ввода 
						//parseInt нужен для перевода строки в переменную 
						var id = parseInt($(this).attr('id')[$(this).attr('id').length-1])+1;

						//переходим на следующее поле, если поле не последнее
						if($('.form-input').length>id){
							$('#ident'+id).focus();
						}
					}
				});

				//функция отображения/сокрытия ошибок
				function shower(ider,reasoner) {
					//если выдает истину, то проверяем, существует ли нужное оповещение. В случае с true выводим сообщение
					if($('#'+ider).length==0){
						//запуск функции счетчика проблем
						marker(1);
						//проверяем необходимость обьекта с ошибками
						showObj();
						$("#alert").append('<p class="form-p" id="'+ider+'">'+reasoner+'</p>');
						
					}
					
				}

				function closeer(ider) {
					//если все хорошо, то удаляем ошибку, если она есть
					if($('#'+ider).length>0){
						//запуск функции счетчика проблем
						marker(0);
						$('#'+ider).remove();
						//проверяем необходимость обьекта с ошибками
						showObj();
						
					}
					
				}

				//даем каждому инпуту id
				var i = 0;
				$('.form-input').each(function(){
					$(this).attr("id", 'ident'+i);
					i++;
				})
				//маска телефона
				$("#ident4").inputmask({mask:"+7(999)999-99-99"});
				$("#ident4").val("<?=$res['phone']?>");
				//Установка масок
				function masks4(){
					//маска телефона
					$("#ident4").inputmask({mask:"+7(999)999-99-99"});
				}
				function masks(){
					if($("#ident4").val()=="")masks4();
				}
				setInterval(masks,100);
			/*--------------------------------------------------------------------*/

			/*----------------------ВАЛИДАЦИЯ ОБЬЕКТОВ (функ)---------------------*/
				//дочерние функции

				//добавление, удаление блока ошибок JS
				function errors_object(){
					if(!$("#alert").html() && $("#alert").length>0){
						if($("#alert").html().trim() === ''){
							$("#alert").remove();
						}	
					}
					else{
						if($("#alert").length==0){
							$("#regform").prepend('<div class = "alert" id="alert"></div>');	
						}
						
					}
				}

				//проверка на наличие ошибок
				function marker(i){
					if(i==0)check_errors--;
					else check_errors++;

					if(check_errors<0)check_errors=0;
				}

				//проверка на кириллицу
				function check_rus(){
					
					//задаем паттерн
					var pattRUS = /^[а-яА-ЯёЁ]+$/;
				
					//делаем проверку на кириллицу (либо на пустое значение)
					if( (!pattRUS.test($('#ident0').val()) && $('#ident0').val()!="") || (!pattRUS.test($('#ident1').val()) && $('#ident1').val()!="") || (!pattRUS.test($('#ident2').val()) && $('#ident2').val()!=""))shower('error_FIO','ФИО только на кириллице');
					else closeer('error_FIO');
				}
				//проверка почты
				function check_mail(){					
					//задаем паттерн для латиницы, цифр и _
					var pattEMAIL = /^[a-zA-Z0-9_]+$/;
					if($("#ident3").val().length < 5 || $("#ident3").val().length > 15){
						shower('error_MAIL1',"Логин должен иметь длину от 5 до 15 символов");
					}
					else{
						closeer('error_MAIL1');
					} 
					if(!pattEMAIL.test($('#ident3').val()) && $('#ident3').val()!=""){
						shower('error_MAIL2',"Логин должен содержать только латиницу, цифры, '_' и заглавные буквы");
					}
					else{
						closeer('error_MAIL2');
					} 	
				}
				//проверка телефона
				function check_phone(){
					
					if(!/^[\+\-\(\)0-9]+$/.test($("#ident4").val()) && $("#ident4").val()!="")shower('error_PHONE','Некорректные данные телефона');
					else{
						closeer('error_PHONE');
					} 
				}
				//проверка паролей
				function check_password(){
					//проверка на совпадение
					if(($("#ident5").val().length>0 && $("#ident6").val().length>0) && ($("#ident5").val() != $("#ident6").val())){
						shower('error_PASS', 'пароли не совпадают');
					}
					else closeer('error_PASS');
					//проверка правильности пароля
					//задаем паттерн
					var pattPASS = /^[0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ,.!?:;\-@\#\$\%\^\&\*\(\)\+\{\}\[\]\|\/\<\>\'\"\`\\\_]{8,}$/;
					if($("#ident5").val().length>32){
						shower('error_PASS1', 'Пароль слишком длинный (максимальная длина 32 символа)');
					}
					else closeer('error_PASS1');
					if(!pattPASS.test($("#ident5").val()) && $("#ident5").val()!=""){
						shower('error_PASS2', 'Пароль слишком короткий, либо имеет недопустимые значения');
					}
					else closeer('error_PASS2');	
				}
				//проверка на пустые значения
				function check_mt(){
					check_emp = false;
					for(var i = 0; i<6; i++){
						var id = $(".form-input").eq(i).attr("id");
						id = id[5];
						
						if(id!='2' && id!='4' && $(".form-input").eq(i).val()==""){check_emp=true;}
					}
				}
				//активация и деактивация кнопок
				function active_btn(){
					//если маркер равен 0, обязательные поля не пусты, лицензия нажата, то кнопка активирована. 
					//В противном случае, деактивирована
					if(check_errors==0 && check_emp==false){
						$("#form-btn1").prop('disabled', false);
					}
					else{
						$("#form-btn1").prop('disabled', true);
						
					}
				}
				//появление или удаление обьекта с ошибками
				function showObj(){
					if(check_errors==0){
						$("#alert").remove();
					}
					else{
						if($("#alert").length==0){
							$("#regform").prepend('<div class = "alert" id="alert"></div>');	
						}
					}
				}

				//проверка уже зарегистрированного пользователя
				function reques(){
					$.ajax({
						url: '../request.php',
						type: 'POST',
						data: {
							message1: $('#ident3').val(), type1:'check_mail',
							message2: $("#ident4").val(), type2:'check_phone'
						},
						success: function(result){
							if(result.result) shower('error_USER','Такой пользователь уже зарегистрирован');
							else{
								closeer('error_USER');
							}
						},
					});

				}

				//главная функция
				function check_main(){

					//проверка на кириллицу
					check_rus();

					//проверка логина
					check_mail();

					//проверка на соответствие телефона
					check_phone();

					//проверка на пустые значения
					check_mt();

					//проверка уже зарегистрированного пользователя
					reques();

					//активация и деактивация кнопок
					active_btn();

				}
			/*--------------------------------------------------------------------*/

			/*----------------------ВАЛИДАЦИЯ ДО РЕГИСТРАЦИИ----------------------*/
				//валидация инпутов
				$('.form-input').on('input', function(){
					check_main();
					
				});
			/*--------------------------------------------------------------------*/

		});
	</script>
	<title>Настройки</title>
</head>
<body id="regform">
	<?
		if(($alert!="" || $check_errors == 1) && isset($_POST['btn1'])){
			echo '
			<div class="alert" id="alert">
			<p class="form-p" id="error_USER">
			'.$alert.'
			</p>';

			for($i=0;$i<count($reason);$i++){
				if(!empty($reason[$i])){
				echo'
				<p class="form-p" id="'.$idReas[$i].'">
				'.$reason[$i].'
				</p>
				';
				}
			}
			echo'
			</div>
			';
			$alert = "";
		}
		else if($alert !="" && isset($_POST['btn2'])){
			echo '
			<div class="alert" id="alert">
			<p class="form-p" id="'.$alerreas.'">
			'.$alert.'
			</p>
			</div>
			';
			$alert = "";
		}

	?>
	<h2 class="form-H">Изменить данные</h2>
	<form class="form" action="" method="post" id="Aform">
		<div class="logotype"></div>
		<div class="form-panel">	
			<a class="back" href="../main.php">назад</a>
			<a class="back" href="../settings/exit.php">Выйти из аккаунта</a>
		</div>		
		<p class="form-p">*Фамлиия</p>
		<input type="text" name="lname" class="form-input" value="<?=$res['lname']?>">
		<p class="form-p">*Имя</p>
		<input type="text" name="fname" class="form-input"value="<?=$res['fname']?>">
		<p class="form-p">Отчество</p>
		<input type="text" name="mname" class="form-input"value="<?=$res['mname']?>">
		<p class="form-p">*Логин</p>
		<input type="text" name="login" class="form-input"value="<?=$res['login']?>">	
		<p class="form-p">Телефон</p>
		<input type="text" name="phone" class="form-input">
		<p class="form-p">*Пароль</p>
		<input type="password" name="password1" class="form-input" >
		<div class="form-panel">
			<input type="submit" name="btn1" class="form-btn" id="form-btn1" value="изменить">
		</div>
		
	</form>
	<h2 class="form-H">Изменить пароль</h2>
	<form class="form" action="" method="post">
		<p class="form-p">Старый пароль</p>
		<input type="password" name="password2" class="form-input">	
		<p class="form-p">Новый пароль</p>
		<input type="password" name="password3" class="form-input">
		<p class="form-p">Подтвердите пароль пароль</p>
		<input type="password" name="password4" class="form-input">
		<div class="form-panel">
			<input type="submit" name="btn2" class="form-btn" value="изменить">
		</div>
		
	</form>

</body>
</html>