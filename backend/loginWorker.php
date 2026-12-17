#!/usr/bin/php
<?php
require_once __DIR__ . '/../RabbitMQ/rabbitMQLib.inc';
require_once __DIR__ . '/authentication/login.php.inc';
require_once __DIR__ . '/../RabbitMQ/logging.php.inc';

function requestManager($request){

	print_r($request);

if (!isset($request['type'])){
       	return array(
		"returnCode" => '1',
		"message" => "Missing request type womp womp"
	);
}
 if ($request['type'] == "login"){
	 $username = trim($request['username'] ?? '');
	 $password = $request['password'] ?? '';
	 
	 if ($username === '' || $password === '')
	 {
		 return array(
			 "returnCode" => 1,
			 "message" => "Username and password are required"
		 );
	 }

	 try
	 {	
		 //this will go into the database and check if username exists
		 $db = new mysqli('127.0.0.1', 'dbUser', '12345', 'authenticationdb' );
		 
		 $chkUser = $db->prepare("SELECT userid, username, password, email FROM users WHERE username = ?");
		 $chkUser->bind_param('s', $username);
		 $chkUser->execute();
		 $user = $chkUser->get_result()->fetch_assoc();
		 $chkUser->close();
	
	if(!$user || !password_verify($password, $user['password']))
	{
		//sendLog("backend", "WARNING", "Login failed");
		echo " login failed for '$username'" . PHP_EOL;
		return array(
			"returnCode" => 1,
			"message" => "Invalid username or password."
		);
	}

	$loginDB = new loginDB();

	$response = $loginDB->startTwoFactor(
		$user['userid'], $user['email']
	);
	$db->close();
	return $response;
	}
	 catch (mysqli_sql_exception $exception)
	{
		echo " DB Error: " . $exception->getMessage() . PHP_EOL;
		//sendLog("backend", "ERROR", "DB Error");
		return array(
			"returnCode" => 1,
			"message" => "Database error, please try again"
		);
	}
	catch (Throwable $exception)
	{
		echo " Error: " . $exception->getMessage() . PHP_EOL;
		//sendLog("backend", "ERROR", "Server Error");
		return array(
			"returnCode" => 1,
			"message" => "Server error, plese try again."
			);
		}
}
else if ($request['type'] == "verifyOTP")
{
    try
    {
        $challengeId = $request['challengeID'] ?? '';
        $otp = $request['otp'] ?? '';

        if ($challengeId === '' || $otp === '')
        {
            return array(
                "returnCode" => 1,
                "message" => "Challenge ID and OTP required"
            );
        }

        $loginDB = new loginDB();

        $response = $loginDB->verifyTwoFactor(
            $challengeId,
            $otp
        );

        if ($response['returnCode'] != 101)
        {
		//sendLog("backend", "INFO", "OTP Error");
            return array(
                "returnCode" => 1,
                "message" => "Invalid or expired OTP"
            );
        }

        // OTP verified, create session
        $userid = $response['userid'];

        $db = new mysqli(
            '127.0.0.1',
            'dbUser',
            '12345',
            'authenticationdb'
        );

        $sessionId = bin2hex(random_bytes(32));

        $date = new DateTime();
        $date->modify('+1 hour');
        $expires_at = $date->format('Y-m-d H:i:s');

        $addSession = $db->prepare("
            INSERT INTO sessions (sessionid, userid, expires_at)
            VALUES (?, ?, ?)
        ");

        $addSession->bind_param('sis', $sessionId, $userid, $expires_at);
        $addSession->execute();
        $addSession->close();

        // Retrieve username for frontend
        $stmt = $db->prepare("
            SELECT username FROM users WHERE userid = ?
        ");

        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $db->close();

	//sendLog("backend", "INFO", "Login Success");
        return array(
            "returnCode" => 0,
            "message" => "Login successful",
            "sessionID" => $sessionId,
            "username" => $user['username']
        );
    }
    catch (Throwable $exception)
    {
        //echo "2FA Error: " . $exception->getMessage() . PHP_EOL;
	sendLog("backend", "WARNING", "2FA Failed");
        return array(
            "returnCode" => 1,
            "message" => "2FA verification failed"
        );
    }
}	
	
}
chdir(__DIR__ . '/../RabbitMQ');

$server = new rabbitMQServer("testRabbitMQ.ini", "loginServer");

echo "Waiting for login information on loginServer..." . PHP_EOL;

$server->process_requests('requestManager');
?>
