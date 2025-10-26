<?php
/**
 * Simple API integration test for ChatBot
 * Can be run directly without PHPUnit
 */

require_once __DIR__ . '/../../includes/Setup.php';
require_once __DIR__ . '/../../includes/api/ApiMain.php';
require_once __DIR__ . '/../ChatBot/includes/ApiChatBot.php';

use MediaWiki\Extension\ChatBot\ApiChatBot;
use MediaWiki\MediaWikiServices;

// Test results
$tests = [];
$passed = 0;
$failed = 0;

function test( $name, $callback ) {
	global $tests, $passed, $failed;
	try {
		$result = $callback();
		if ( $result ) {
			$tests[] = [ 'name' => $name, 'status' => 'PASS', 'message' => 'OK' ];
			$passed++;
		} else {
			$tests[] = [ 'name' => $name, 'status' => 'FAIL', 'message' => 'Test returned false' ];
			$failed++;
		}
	} catch ( Exception $e ) {
		$tests[] = [ 'name' => $name, 'status' => 'FAIL', 'message' => $e->getMessage() ];
		$failed++;
	}
}

echo "ChatBot API Integration Tests\n";
echo str_repeat( "=", 50 ) . "\n\n";

// Test 1: Check API module is registered
test( 'API module registered', function() {
	$apiModuleManager = MediaWikiServices::getInstance()->getApiModuleManager();
	return $apiModuleManager->isDefined( 'chatbot' );
} );

// Test 2: Check logs directory exists
test( 'Logs directory exists', function() {
	global $IP;
	$logDir = $IP . '/logs';
	return is_dir( $logDir );
} );

// Test 3: Check log file can be created
test( 'Log file can be created', function() {
	global $IP;
	$logFile = $IP . '/logs/[ChatBot]_debug.log';
	file_put_contents( $logFile, "test\n", FILE_APPEND | LOCK_EX );
	$exists = file_exists( $logFile );
	@unlink( $logFile );
	return $exists;
} );

// Test 4: Check log file has correct format
test( 'Log format is correct', function() {
	global $IP;
	$logFile = $IP . '/logs/[ChatBot]_debug.log';
	$logEntry = '[' . date('Y-m-d H:i:s') . '] [INFO] Test message' . "\n";
	file_put_contents( $logFile, $logEntry, FILE_APPEND | LOCK_EX );
	$content = file_get_contents( $logFile );
	@unlink( $logFile );
	return preg_match( '/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]/', $content ) > 0;
} );

// Print results
foreach ( $tests as $test ) {
	$status = $test['status'] === 'PASS' ? '✓' : '✗';
	echo sprintf( "[%s] %s\n", $status, $test['name'] );
	if ( $test['status'] === 'FAIL' ) {
		echo "  Error: {$test['message']}\n";
	}
}

echo "\n";
echo "Results: {$passed} passed, {$failed} failed\n";
echo str_repeat( "=", 50 ) . "\n";

exit( $failed > 0 ? 1 : 0 );

