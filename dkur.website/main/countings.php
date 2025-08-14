<?
$bd_host = "localhost";
$bd_login = "u2587439_dkur";
$bd_password = "XeUzTNDC41HtDvglGOH1";
$bd_name = "u2587439_dkur";

$sql = new mysqli($bd_host, $bd_login, $bd_password, $bd_name);

if($sql->connect_errno)echo "Ошибка подключения бд: ",$sql->connect_error;
$sql->query("SET NAMES 'utf8'");

$select_usr=$sql->query("SELECT COUNT(`users_role`.`role`) as `n` FROM `users_role`");
$select_adm=$sql->query("SELECT COUNT(`users_role`.`role`) as `n` FROM `users_role` JOIN `users_status` ON `users_status`.`id_user` = `users_role`.`id_user` WHERE `users_role`.`role` = 'admin' AND `users_status`.`status` = 'OK'");
$select_mod=$sql->query("SELECT COUNT(`users_role`.`role`) as `n` FROM `users_role` JOIN `users_status` ON `users_status`.`id_user` = `users_role`.`id_user` WHERE `users_role`.`role` = 'moderator' AND `users_status`.`status` = 'OK'");
$usr = $select_usr->fetch_array();
$adm = $select_adm->fetch_array();
$mod = $select_mod->fetch_array();

$usr['n'] ?? 0;
$adm['n'] ?? 0;
$mod['n'] ?? 0;

header("Content-Type: text/json; charset=utf-8");
echo json_encode(array(
		'usr' =>$usr['n'],
		'adm' =>$adm['n'],
		'mod' =>$mod['n'],

));


?>