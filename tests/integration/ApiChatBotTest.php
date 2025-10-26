<?php
/**
 * @file
 * Integration tests for ChatBot API
 */

namespace MediaWiki\Extension\ChatBot\Tests\Integration;

use ApiTestCase;
use MediaWiki\Extension\ChatBot\ApiChatBot;
use MediaWiki\MediaWikiServices;

/**
 * @group Extension
 * @group ChatBot
 */
class ApiChatBotTest extends ApiTestCase {
	
	/**
	 * @var string
	 */
	private $logFile;
	
	/**
	 * Set up test environment
	 */
	public function setUp(): void {
		parent::setUp();
		
		// Set up log file path
		global $IP;
		$logDir = $IP . '/logs';
		if ( !is_dir( $logDir ) ) {
			@mkdir( $logDir, 0777, true );
		}
		$this->logFile = $logDir . '/[ChatBot]_debug.log';
	}
	
	/**
	 * Clean up after tests
	 */
	public function tearDown(): void {
		// Clean up log files
		if ( file_exists( $this->logFile ) ) {
			@unlink( $this->logFile );
		}
		
		parent::tearDown();
	}
	
	/**
	 * Test API module is registered
	 */
	public function testApiModuleExists() {
		$apiModuleManager = MediaWikiServices::getInstance()->getApiModuleManager();
		$this->assertTrue(
			$apiModuleManager->isDefined( 'chatbot' ),
			'ChatBot API module should be registered'
		);
	}
	
	/**
	 * Test status action returns correct response
	 */
	public function testStatusAction() {
		$result = $this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'status',
		] );
		
		$this->assertArrayHasKey( 'status', $result[0] );
		$this->assertArrayHasKey( 'chatbot', $result[0] );
		
		$status = $result[0]['chatbot'];
		$this->assertEquals( 'running', $status['status'] );
		$this->assertArrayHasKey( 'deepseek_configured', $status );
		$this->assertArrayHasKey( 'zhipuai_configured', $status );
		$this->assertArrayHasKey( 'model', $status );
		$this->assertArrayHasKey( 'timestamp', $status );
	}
	
	/**
	 * Test tools action returns available tools
	 */
	public function testToolsAction() {
		$result = $this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'tools',
		] );
		
		$this->assertArrayHasKey( 'tools', $result[0] );
		$tools = $result[0]['tools'];
		$this->assertIsArray( $tools );
		$this->assertGreaterThan( 0, count( $tools ), 'Should have at least one tool' );
		
		// Check first tool structure
		$firstTool = $tools[0];
		$this->assertArrayHasKey( 'name', $firstTool );
		$this->assertArrayHasKey( 'description', $firstTool );
	}
	
	/**
	 * Test logs action returns conversation logs
	 */
	public function testLogsAction() {
		$result = $this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'logs',
			'limit' => 10,
		] );
		
		$this->assertArrayHasKey( 'logs', $result[0] );
		$this->assertIsArray( $result[0]['logs'] );
	}
	
	/**
	 * Test log file is created when API is called
	 */
	public function testLogFileCreation() {
		// Clean up existing log file
		if ( file_exists( $this->logFile ) ) {
			@unlink( $this->logFile );
		}
		
		// Make API call
		$this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'status',
		] );
		
		// Check log file exists
		$this->assertFileExists( $this->logFile, 'Log file should be created' );
		
		// Check log file has content
		$logContent = file_get_contents( $this->logFile );
		$this->assertNotEmpty( $logContent, 'Log file should not be empty' );
		$this->assertStringContainsString( 'API called', $logContent );
		$this->assertStringContainsString( 'action: status', $logContent );
	}
	
	/**
	 * Test logs directory is created if it doesn't exist
	 */
	public function testLogsDirectoryCreation() {
		global $IP;
		$logDir = $IP . '/logs';
		
		// Make API call
		$this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'status',
		] );
		
		// Check logs directory exists
		$this->assertDirectoryExists( $logDir, 'Logs directory should be created' );
	}
	
	/**
	 * Test API response format is correct
	 */
	public function testApiResponseFormat() {
		$result = $this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'status',
		] );
		
		// Check response structure
		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 0, $result ); // Data
		$this->assertArrayHasKey( 1, $result ); // Continue params
		
		$data = $result[0];
		$this->assertArrayHasKey( 'chatbot', $data );
	}
	
	/**
	 * Test multiple consecutive API calls work correctly
	 */
	public function testMultipleConsecutiveCalls() {
		for ( $i = 0; $i < 5; $i++ ) {
			$result = $this->doApiRequest( [
				'action' => 'chatbot',
				'action_type' => 'status',
			] );
			
			$this->assertArrayHasKey( 'chatbot', $result[0] );
		}
		
		// Check log file contains all entries
		if ( file_exists( $this->logFile ) ) {
			$logContent = file_get_contents( $this->logFile );
			$this->assertGreaterThanOrEqual(
				5,
				substr_count( $logContent, 'API called' ),
				'Log file should contain multiple API calls'
			);
		}
	}
	
	/**
	 * Test that log entries include timestamp
	 */
	public function testLogTimestamps() {
		$this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'status',
		] );
		
		if ( file_exists( $this->logFile ) ) {
			$logContent = file_get_contents( $this->logFile );
			
			// Check for timestamp format: [YYYY-MM-DD HH:MM:SS]
			$this->assertMatchesRegularExpression(
				'/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]/',
				$logContent,
				'Log entries should include timestamps'
			);
		}
	}
	
	/**
	 * Test that log entries are appended correctly
	 */
	public function testLogAppending() {
		// Make two API calls
		$this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'status',
		] );
		
		$firstSize = filesize( $this->logFile );
		
		$this->doApiRequest( [
			'action' => 'chatbot',
			'action_type' => 'status',
		] );
		
		$secondSize = filesize( $this->logFile );
		
		// Second call should increase file size
		$this->assertGreaterThan( $firstSize, $secondSize, 'Log should append, not overwrite' );
	}
}

