<?php
function damirigma($login, $password){
	$newpassword = "";
	for($i=0;$i<strlen($password);$i++){
		if($i==0){ 
			$newpassword=$newpassword.$login[0].$login[1].$password[$i]; 
		}
		else if($i==strlen($password)-1){
			$newpassword=$newpassword.$password[$i].$login[strlen($login)-2].$login[strlen($login)-1]; 
		}
		else if($i==intdiv(strlen($password),2)){
			$newpassword=$newpassword.$password[$i];
			for($j=2;$j<strlen($login)-2;$j++){
				$newpassword=$newpassword.$login[$j];
			}
		}
		else{
			$newpassword=$newpassword.$password[$i];
		}
	}



	return hash('sha256', $newpassword);
}
function rus($text){
	
	if (!preg_match("/[^А-ЯЁа-яё]/iu", $text)) {
		return 0;
	}
	else return 1;
}
function login($text){
	if(preg_match("/[^A-Za-z0-9_]/iu", $text)){
		return 0;
	}
	else return 1;
}

?>