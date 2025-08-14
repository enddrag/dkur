<?
include "../settings/config.php";
include "../settings/damirigma.php";
if(!isset($_SESSION['id'])){
	header("location: ../signin.php");
	exit();
}
//проходимся по каждому письму
for($i=0;$i<count($_POST['messages']);$i++){
	//проверяем, существует ли данное письмо
	$idmes = strip_tags($_POST['messages'][$i]);
	$id = $_SESSION['id'];
	$date = date('Y-m-d H:i:s');

	$select_arch = $sql->query("SELECT * FROM `messages_deleted` WHERE `id_user` = '$id' AND `id_message` = '$idmes'");
	$res_arch = $select_arch->fetch_array();
	
	if(empty($res_arch['id_message'])){
		//удаляем выбранное письмо
		$sql->query("INSERT INTO `messages_deleted`(`id_message`, `id_user`, `deleted_at`) VALUES('$idmes','$id','$date')");
		echo "Удалено: ".$idmes."\n";
	}
}



?>