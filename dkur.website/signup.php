<?php
include "settings/config.php";
include "settings/damirigma.php";
if(!empty($_SESSION['id'])){
	header("location: main.php");
	exit();
}


if(isset($_POST["btn"])){
	//считывание вводимых данных
	$reg[0]=strip_tags($_POST['lname']);
	$reg[1]=strip_tags($_POST['fname']);
	$reg[2]=strip_tags($_POST['mname']);
	$reg[3]=strip_tags($_POST['login']);
	$reg[4]=strip_tags($_POST['phone']);
	$reg[5]=strip_tags($_POST['password1']);
	$reg[6]=strip_tags($_POST['password2']);
	$date = date('Y-m-d H:i:s');

	//вводим переменную проверки на достоверность данных
	for($i=0;$i<count($reg)-1;$i++){
		$check[$i]=0;
		$reason[$i]="";
		$idReas[$i]="";
		$emp = 0;
	}


	//проверяем достоверность всех данных
	for($i=0;$i<count($reg);$i++){
		//если элемент пустой, то проверка не пройдена
		if(empty($reg[$i]) && $i!=2 && $i!=4){
			$emp = 1;
			$check[$i]=1;
		}
		//проверка ФИО
		else if($i>=0 && $i<=2){
			//проверяем введенное ФИО
			$check[$i]=rus($reg[$i]);
			if($check[$i]==1){
				$reason[0]="Только на кириллица";
				$idReas[0]="error_FIO";
			}


			//если проверяем отчество, которое может быть пустым  (не обязательное к заполнению)
			if(empty($reg[$i]) && $i==2)$check[$i]=0;
		}
		

		//проверка Логина
		else if($i==3){
			$login = $reg[$i];
			$checklogin = login($login);
			//Если логин слишком короткий, то проверка не пройдена
			if(mb_strlen($login)<5 || mb_strlen($login)>15){
				$check[$i]=1;
				$reason[$i]="Логин должен быть от 5 до 15 символов";
				$idReas[$i]="error_MAIL1";
			}
			else if($checklogin	== 0){
				$check[$i]=1;
				$reason[$i]="Логин должен содержать только латиницу, цифры, '_' и заглавные буквы";
				$idReas[$i]="error_MAIL2";
			}
			//если длина логина удомлетворяет условию то проверяем на совпадение из БД
			else{


				//вводим запрос
				$select = $sql->query("
					SELECT `users`.`id_user`,`users`.`login`
					FROM `users` 
					WHERE `users`.`login` = '$reg[$i]';
				");


				//проверяем на то, выдал ли нам запрос какие-нибудь данные (в случае, если да, то проверка не пройдена)
				$result = $select->fetch_array();
				if(!empty($result['id_user'])){
					$check[$i]=1;
					$reason[$i]="Такой пользователь уже существует";
					$idReas[$i]="error_USER";
				}
			}
		}

		//проверка телефона
		else if($i==4){

			// задаем паттерн для телефона
			$pattern = '/^\+7\(\d{3}\)\d{3}-\d{2}-\d{2}$/';
			if(!preg_match($pattern, $reg[$i])){
				$reg[$i] = "";
			}
			else{
				$select_phone = $sql->query("SELECT `phone` FROM `users_contact` WHERE `phone` = '$reg[$i]'");
				$res_phone = $select_phone->fetch_array();

				if(!empty($res_phone['phone'])){
					$check[$i]=1;
					$reason[$i]='такой телефон уже зарегистрирован';
					$idReas[$i]="error_USER";
				}
			}
		}

		//проверка паролей
		else if($i==5){
			//пароли должны быть длиннее 7ми и пароли должны совпадать, иначе проверка не пройдена
			if($reg[$i]!=$reg[$i+1] || mb_strlen($reg[$i])<8){
				$check[$i]=1;
				$reason[$i]="Пароли не совпадают или слишком короткие";
				$idReas[$i]="error_PASS";
			}
			else if(mb_strlen($reg[$i])>32){
				$check[$i] = 1;
				$reason[$i] = "Пароль слишком длинный";
				$idReas[$i]="error_PASS1";
			}
			else if(!preg_match('/^[0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ,.!?:;\-@\#\$\%\^\&\*\(\)\+\{\}\[\]\|\/\<\>\'\"\`\\\_]+$/', $reg[$i])){
				$check[$i] = 1;
				$reason[$i] = "Недопустимые символы в пароле";
				$idReas[$i]="error_PASS2";
			}
			else{
				$password = damirigma($reg[3],$reg[5]);
			}
		}
	}


	//если ошибок нет, то true
	$allcheck = 1;
	for($i=0;$i<count($check);$i++){
		if($check[$i]==1)$allcheck=0;
	}


	//если переменная true, то отправка данных в бд
	if($allcheck==1){


		//первый этап записи в базу данных
		$sql->query("INSERT INTO `users`(`login`, `password`, `created_at`, `edited_at`) VALUES ('$reg[3]','$password','$date','$date')");

		//продолжается запись в базу данных
		$selectID = $sql->query("SELECT `id_user` FROM `users` WHERE `login` = '$reg[3]'");
		$resID = $selectID->fetch_array();				
		if(!empty($resID['id_user'])){
			$id = $resID['id_user'];
			//формирование всех ключей
			registration($id, $reg[6], $sql);
			//шифрование персональных данных и отправка их в бд
			createFIO($id, $reg[0],$reg[1],$reg[2],$sql);
			$sql->query("
				INSERT INTO `users_alert`(`id_user`, `alerts`) 
				VALUES ('$id','0');
			");
			$sql->query("
				INSERT INTO `users_contact`(`id_user`, `phone`) 
				VALUES ('$id','$reg[4]');
			");
			$sql->query("
				INSERT INTO `users_role`(`id_user`, `role`) 
				VALUES ('$id','user');
			");
			$sql->query("
				INSERT INTO `users_status`(`id_user`, `status`) 
				VALUES ('$id','OK');
			");

			
		}



		//запрос данных для начала сессии
		$select = $sql->query("
			SELECT `users`.`id_user`,`users`.`login`,`users_info`.`lname`,`users_info`.`fname`,`users_info`.`mname`,`users_role`.`role`
			FROM `users` 
			JOIN `users_role` ON `users_role`.`id_user` = `users`.`id_user`
			JOIN `users_info` ON `users_info`.`id_user` = `users`.`id_user`
			WHERE `users`.`login` = '$reg[3]';
		");


		//если данные есть, заполняем переменные сессии
		$res = $select->fetch_array();
		if(!empty($res)){
			$_SESSION['id'] = $res['id_user'];
			$_SESSION['login'] = $res['login'];
			getFIO($sql);
			$_SESSION['role'] = $res['role'];
			header("location: main.php");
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
	<link rel="stylesheet" type="text/css" href="style/main.css">
	<link rel="stylesheet" type="text/css" href="style/auth.css">
	<link rel="stylesheet" type="text/css" href="style/logo.css">
	<link rel="icon" type="image/png" href="img/logo.png">
	<script type="text/javascript" src="scripts/jquery/jquery.min.js"></script>
 	<script type="text/javascript" src="scripts/jquery/jquery.inputmask.js"></script>
 	<script type="text/javascript">
		$(document).ready(function(){
			/*-------------------Начальные функции и переменные-------------------*/
				//счетчик ошибок
				var check_errors = 0;
				//проверка на пустоту
				var check_emp = false;

				//сразу деактивируем кнопку отправки
				$(".form-btn").prop('disabled', true);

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
					for(var i = 0; i<$(".form-input").length; i++){
						var id = $(".form-input").eq(i).attr("id");
						id = id[5];
						
						if(id!='2' && id!='4' && $(".form-input").eq(i).val()=="")check_emp=true;
					}
				}
				//активация и деактивация кнопок
				function active_btn(){
					//если маркер равен 0, обязательные поля не пусты, лицензия нажата, то кнопка активирована. 
					//В противном случае, деактивирована
					if(check_errors==0 && check_emp==false){
						$(".form-btn").prop('disabled', false);
					}
					else{
						$(".form-btn").prop('disabled', true);
						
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
						url: 'request.php',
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

					//проверка паролей
					check_password();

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
	<title>Регистрация</title>
</head>
<body id="regform">
	<?
		//если кнопка нажата и все проверки пройдены, то показываем пользователю, где он ошибся
		if(isset($_POST['btn'])){


			//если переменная false, то показываем пользователю, где он ошибся
			if($allcheck!=1){
				echo '
					<div class="alert" id="alert">
				';
				if($emp == 1){
				echo'
					<p class="form-p">Заполните все обязательные поля (*)</p>
				';
				}
				for($i=0;$i<count($reason);$i++){
					if(!empty($reason[$i])){
						echo'
					<p class="form-p" id="'.$idReas[$i].'">'.$reason[$i].'</p>
						';
					}
				}
				echo '
					</div>
				';
			}
		}
	?>
	<form class="form" action="" method="post" id="Aform">
		<div class="logotype"></div>
		<p class="form-p">*Фамлиия</p>
		<input type="text" name="lname" class="form-input">
		<p class="form-p">*Имя</p>
		<input type="text" name="fname" class="form-input">
		<p class="form-p">Отчество</p>
		<input type="text" name="mname" class="form-input">
		<p class="form-p">*Логин</p>
		<input type="text" name="login" class="form-input">
		<p class="form-p">Телефон</p>
		<input type="text" name="phone" class="form-input">
		<p class="form-p">*Пароль</p>
		<input type="password" name="password1" class="form-input">
		<p class="form-p">*Подтвердить пароль</p>
		<input type="password" name="password2" class="form-input">
		<div class="form-panel">
			<a href="signin.php" class="form-a">уже есть аккаунт</a>
			<input type="submit" name="btn" class="form-btn" value="Регистрация">
		</div>
		
	</form>

</body>
</html>