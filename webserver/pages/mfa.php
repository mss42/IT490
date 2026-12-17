<?php
session_start();

//checks to see if user is logged in by looking at username
if (!isset($_SESSION['mfa']) || !isset($_SESSION['challengeID'])) {
	header("Location: login.php");
	exit();
}

require_once __DIR__ . '/../../RabbitMQ/rabbitMQLib.inc';

//sends request to the backend an returns the reply
function sendToQueue($server, $request) {
	$oldDir = getcwd();
	chdir( __DIR__ . '/../../RabbitMQ');
	$client = new rabbitMQClient("testRabbitMQ.ini", $server);
	chdir($oldDir);
 	return $client->send_request($request);
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	$otp = trim($_POST['otp']);

	if (strlen($otp) != 6 || !ctype_digit($otp)) {
		$msg = "Enter the 6 digit code that was sent to your email";
	}
	else {
		$request = array();
		$request['type'] = "verifyOTP";
		$request['challengeID'] = $_SESSION['challengeID'];
		$request['otp'] = $otp;

		$reply = sendToQueue("loginServer", $request);

		if (isset($reply['returnCode']) && $reply['returnCode'] == 0) {

			session_regenerate_id(true);

			$_SESSION['username'] = $_SESSION['mfa'];

			if(isset($reply['sessionID'])) {
				$_SESSION['sessionID'] = $reply['sessionID'];
			}

			unset($_SESSION['mfa']);
			unset($_SESSION['challengeID']);
			header("Location: landing.php");
			exit();
		}
		elseif (isset($reply['returnCode']) && $reply['returnCode'] == 1) {
			$msg = "Invaild or the code has expired";
		}
	
		else {
			$msg = "Something went wrong. Try again";
		}
	}
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>MFA</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous"> 
	<link rel="stylesheet" href="main.css"> 
</head>
<body style="background-color: #A6B8C9;">
	<h3>Enter your One Time Password</h3>
	<p>An email containing a 6 digit code has been sent to the email that is attached to your account</p>

	<form method="POST">
		<div>
			<label for="otp">Code</label>
			<input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required />
		</div>
		<input type="submit" value="Verify">
	</form>
	
	<a href="login.php" class="button">Back to login</a>


</body>
</html>


