<?php

session_start();
ob_start();


require_once __DIR__ . '/../../RabbitMQ/rabbitMQLib.inc';

//checks to see if page is submited
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

	if (isset($_POST['username'])) {
		$username = trim($_POST['username']);
	}
	else {
		$username = '';
	}

	if (isset($_POST['password'])) {
		$password = trim($_POST['password']);
	}
	else {
		$password = '';
	}

	//save dir
	$oldDir = getcwd();

	//change to rabbit folder
	chdir(__DIR__ . '/../../RabbitMQ');

	$client = new rabbitMQClient("testRabbitMQ.ini", "loginServer");

	//change back to the original DIR
	chdir($oldDir);

	$request = array();
	$request['type'] = "login";
	$request['username'] = $username;
	$request['password'] = $password;

	
	
	$response = $client->send_request($request);

/*
	if (!is array($response) || !isset($response['returnCode'])) {
		$_SESSION['error'] = "Unexpected error from server. Try Again";
		header("Location: login.php");
		exit();
	}
*/ 
	//login successful
//	if ($response['returnCode'] == 0) {    need this just in case mfa not work

	//new test
	if ($response['returnCode'] == 200 && $response['requires2FA'] == true  && isset($response['challengeID'])) {

		$_SESSION['mfa'] = $username;
		$_SESSION['challengeID'] = $response['challengeID'];
		header("Location: mfa.php");
		exit();
	}
	else {
		$_SESSION['error'] = "Login Failed";
		header("Location: login.php");
		exit();
	}



		/* start of old test for mfa
		if(isset($response['username'])) {
			$_SESSION['mfa'] = $response['username'];
		}
		else {
			$_SESSION['mfa'] = $username;
		}

		//conecting mfa to authServer
		//save dir
		$oldDir = getcwd();

		//change to rabbit folder
		chdir(__DIR__ . '/../../RabbitMQ');

		$client = new rabbitMQClient("testRabbitMQ.ini", "authServer");

		//change back to the original DIR
		chdir($oldDir);

		//mfa request
		$mfaRequest = array();
		$mfaRequest['type'] = "getOTP";
		$mfaRequest['userid'] = $response['userid'];
		$mfaRequest['email'] = $response['email'];

		$mfaResponse = $client->send_request($mfaRequest);

		if (isset($mfaResponse['returnCode']) && $mfaResponse['returnCode'] == 200) {
			$_SESSION['challengeID'] = $mfaResponse['challengeID'];
			header("Location: mfa.php");
			exit();
		}
		else {
			unset($_SESSION['mfa']);
			$_SESSION['error'] = "Could not send OTP";
			header("Location: login.php");
			exit();
		}
	}
	else {
		$_SESSION['error'] = "Invalid username or password";
		header("Location: login.php");
		exit();
	}

	//end of test code above 
*/

/*   commented out until delet if error since this was directing to landing had to change since now mfa is needed
		//create a session id 
		session_regenerate_id(true);

		//checks to see if a username was returned
		if (isset($response['username'])) {
			$_SESSION['username'] = $response['username'];
		}
		else {
			$_SESSION['username'] = $username;
		}
		
		//checks for a session id
		if (isset($response['sessionID'])) {
			$_SESSION['sessionID'] = $response['sessionID'];
		}
		else {
			$_SESSION['sessionID'] = '';
		}

		header("Location: landing.php");
		exit();
	}
} */   //delete if error
/*
//logs user in if return code was succesful
if ($response['returnCode'] == 0) {

	session_regenerate_id(true);
	$_SESSION['username'] = $response['username'];
	$_SESSION['sessionId'] = $response['password'];
	header("Location: landing.php");
	exit();
}
 */
	// if not 0 then login failed
/*
	if (isset($response['message'])) {
		$_SESSION['error'] = $response['message'];
	}
	else {
		$_SESSION['error'] = "Invalid username or password";
	}

	header("Location: login.php");
	exit();
}


 */


/*
$client = new rabbitMQClient("testRabbitMQ.ini", "authoServer");

$request = array();
$request['type'] = "login";
$request['username'] = "username";
$request['password'] = "password";


$response = $client->send_request($request);

if (isset($response['returnCode']) && $response['returnCode'] == 0) {
	header("Location: landing.php");
	exit();
}
else {
	header("Location: login.php");
	exit();
}

// old code under


$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

//checks users input
if (username === '' || $password === '') {
	$_SESSION['error'] = "Username and password required.";
	header("Location: login.php");
	exit();
}

//fix for reading host and rabbitmqq ini files..looks like this may be the issue?
$oldDir = getcwd();
chdir(__DIR__ . '/../../RabbitMQ');
$client = new rabbitMQClient("testRabbitMQ.ini", "loginServer");
chdir($oldDir);


if (!is_array($reponse) || !isset($response['returnCode'])) {
	$_SESSION['error'] = "Unexpected reply from server. Try Again.";
	header("Location: login.php");
	exit();
}

//testing by removing the cmomment from this bottom part
 
//logs user in if return code was succesful
if ($response['returnCode'] == 0) {

	session_regenerate_id(true);
	$_SESSION['username'] = $response['username'];
	$_SESSION['sessionId'] = $response['password'];
	header("Location: landing.php");
	exit();
}

//now this will be an error handing and let us know what the error was from the db side

$_SESSION['error'] = $response['message'];
header("Location: login.php");
exit();
 
 */
} 

?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial scale=1.0">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous"> 
	<link rel="stylesheet" href="main.css">
	<title>Login</title> 
</head>
<body>
	<div class="Authentication_container">
		<h1>Login</h1>
		<form action="login.php" method="POST">
			<div class="Authentication_form">
				<label for="username">Username</label>
				<input type="text" id="username" name="username" required />
			</div>
			<div class="Authentication_form">
				<label for="password">Password</label>
				<input type="password" id="password" name="password" required />
			</div>
			<input type="submit" id="login" value="Login" class="submit_button" />
		</form>
		
		<div class="register_link">
			<a href="register.php" class="button">Create Account</a>
		</div>
	</div>
</body>
</html>
