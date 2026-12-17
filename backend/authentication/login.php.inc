<?php

class loginDB
{
private $logindb;

public function __construct()
{
        $this->logindb = new mysqli("127.0.0.1","dbUser","12345","authenticationdb");

        if ($this->logindb->connect_errno != 0)
        {
                echo "Error connecting to database: ".$this->logindb->connect_error.PHP_EOL;
                exit(1);
        }
        echo "correctly connected to database".PHP_EOL;
}

public function validateLogin($username,$password)
{
        $un = $this->logindb->real_escape_string($username);
        $pw = $this->logindb->real_escape_string($password);
        $statement = "select * from users where username = '$un'";
        $response = $this->logindb->query($statement);

        while ($row = $response->fetch_assoc())
        {
                echo "checking password for $username".PHP_EOL;
                if ($row["password"] == $pw)
                {
                        echo "passwords match for $username".PHP_EOL;
			return $row["userid"];// password match return userid
                }
                echo "passwords did not match for $username".PHP_EOL;
        }
        return false;//no users matched username
}

public function createAccount($username, $password, $email)
{
	$un = $this->logindb->real_escape_string($username);
        $pw = $this->logindb->real_escape_string($password);
	$em = $this->logindb->real_escape_string($email);
	
	$statement = $this->logindb->prepare("INSERT INTO users (username, password, email)
								 VALUES (?, ?, ?)");
	if(!$statement){
                echo "Prep failed:( -->" . $this->sessiondb->error . PHP_EOL;
                return false;
	$statement->bind_param("sss", $un, $pw, $em);
	$result = $statement->execute();

	if($result){
		echo "created account" . PHP_EOL;
		return true;
	} else {
		echo "error creating account" . PHP_EOL;
		return false;
	}

}
}

public function startTwoFactor($userid, $email)
{
    // Generate 6 digit OTP and hash
    $otp = (string) random_int(100000, 999999);
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);

    $challengeId = bin2hex(random_bytes(32));

    // Store OTP
    $stmt = $this->logindb->prepare("
        INSERT INTO login_otps
        (userid, challenge_id, otp_hash, expires_at)
        VALUES (?, ?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 5 MINUTE))
        ON DUPLICATE KEY UPDATE
            challenge_id = VALUES(challenge_id),
            otp_hash = VALUES(otp_hash),
            expires_at = VALUES(expires_at),
            created_at = UTC_TIMESTAMP()
    ");

    $stmt->bind_param("iss", $userid, $challengeId, $otpHash);
    $stmt->execute();
    $stmt->close();

    //Send email
    $subject = "Your 2FA Code";
    $message = "Your verification code is: " . $otp .
               "\nIt expires in 5 minutes.";

    $sent = mail($email, $subject, $message);

    // Delete OTP if email fails
    if (!$sent) {
        $stmt = $this->logindb->prepare("
            DELETE FROM login_otps
            WHERE userid = ? AND challenge_id = ?
        ");

        $stmt->bind_param("is", $userid, $challengeId);
        $stmt->execute();
        $stmt->close();

        return [
            "returnCode" => 500,
            "message" => "Unable to send email"
        ];
    }

    return [
        "returnCode" => 200,
        "requires2FA" => true,
        "challengeID" => $challengeId
    ];
}

public function verifyTwoFactor($challengeId, $enteredOTP)
{
    // Retrieve stored OTP
    $stmt = $this->logindb->prepare("
        SELECT userid, otp_hash
        FROM login_otps
        WHERE challenge_id = ?
        AND expires_at > UTC_TIMESTAMP()
    ");

    $stmt->bind_param("s", $challengeId);
    $stmt->execute();

    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Verify OTP
    if ($record && password_verify($enteredOTP, $record['otp_hash']))
    {
        $userid = $record['userid'];

        // Delete OTP after successful verification
        $stmt = $this->logindb->prepare("
            DELETE FROM login_otps
            WHERE userid = ?
        ");

        $stmt->bind_param("i", $userid);
        $stmt->execute();
        $stmt->close();

        return [
            "returnCode" => 101,
            "message" => "OTP verified",
            "userid" => $userid
        ];
    }

    return [
        "returnCode" => 100,
        "message" => "Invalid or expired OTP"
    ];
}

}
?>

