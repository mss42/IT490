#!/usr/bin/php
<?php
require_once __DIR__ . '/../RabbitMQ/rabbitMQLib.inc';

function requestManager($request)
{
	if(!isset($request['type'], $request['source'], $request['level'], $request['message']))
	{
		return array("returnCode" => 1, "message" => "Missing logging info");
	}

	if ($request['type']= "log")
	{
		$timestamp = date("Y-m-d H:i:s");
		$source = $request['source'];
		$level = $request['level'];
		$message = $request['message'];
		//delete line breaks
		$source = str_replace(array("\r", "\n"), " ", $source);
		$level = str_replace(array("\r", "\n"), " ", $level);
		$message = str_replace(array("\r", "\n"), " ", $message);

		//log format
		$log = "[$timestamp] [$source] [$level] $message" . PHP_EOL;

		//add to log file
		$result = file_put_contents("/var/log/it490/distributed.log", $log, FILE_APPEND | LOCK_EX);
		if($result === false)
		{
			return array("returnCode" => 1, "message" => "Failed to write log");

		}
		return array("returnCode" => 0, "message" => "Log saved");
	}
		return array("returnCode" => 1, "message" => "Invalid request type");

}

$server = new rabbitMQServer("testRabbitMQ.ini", "loggingServer");
echo "Waiting for logging request..." . PHP_EOL;

$server->process_requests('requestManager');
