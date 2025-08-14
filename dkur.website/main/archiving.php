<?
include "../settings/config.php";
include "../settings/damirigma.php";
if(!isset($_SESSION['id'])){
	header("location: ../signin.php");
	exit();
}
//проходимся по каждому письму
for($i=0;$i<count($_POST['messages']);$i++){
	//проверяем, есть ли данное письмо в архиве
	$idmes = strip_tags($_POST['messages'][$i]);
	$id = $_SESSION['id'];
	$date = date('Y-m-d H:i:s');
	$select_arch = $sql->query("SELECT * FROM `messages_archive` WHERE `id_user` = '$id' AND `id_message` = '$idmes'");
	$res_arch = $select_arch->fetch_array();
	if(empty($res_arch['id_message'])){
		$sql->query("INSERT INTO `messages_archive`(`id_message`, `id_user`, `added_at`) VALUES('$idmes','$id','$date')");
	}
	else{
		$sql->query("DELETE FROM `messages_archive` WHERE `id_user` = '$id' AND `id_message` = '$idmes'");
	}
}



?>