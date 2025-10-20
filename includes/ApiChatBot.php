<?php
/**
 * ChatBot API模块
 * 
 * @file
 * @ingroup Extensions
 */

namespace MediaWiki\Extension\ChatBot;

use ApiBase;
use MediaWiki\MediaWikiServices;

class ApiChatBot extends ApiBase {
	
	public function execute() {
		// 强制输出调试信息到错误日志
		error_log( 'ChatBot API execute() called' );
		
		$params = $this->extractRequestParams();
		$action = $params['action_type'] ?? 'chat';
		
		// 调试日志
		wfDebugLog( 'ChatBot', 'API called with action: ' . $action . ', user: ' . $this->getUser()->getName() );
		error_log( 'ChatBot API action: ' . $action );
		
		// 检查用户权限（状态检查不需要权限）
		if ( $action !== 'status' && !$this->getUser()->isAllowed( 'chatbot-use' ) ) {
			wfDebugLog( 'ChatBot', 'Permission denied for user: ' . $this->getUser()->getName() );
			$this->dieWithError( 'chatbot-permission-denied' );
		}
		
		switch ( $action ) {
			case 'chat':
				$this->handleChat( $params );
				break;
			case 'status':
				$this->handleStatus();
				break;
			default:
				wfDebugLog( 'ChatBot', 'Invalid action: ' . $action );
				$this->dieWithError( 'chatbot-invalid-action' );
		}
	}
	
	/**
	 * 处理聊天请求
	 */
	private function handleChat( $params ) {
		$message = $params['message'] ?? '';
		
		wfDebugLog( 'ChatBot', 'Chat request - message length: ' . strlen( $message ) );
		
		if ( empty( $message ) ) {
			wfDebugLog( 'ChatBot', 'Empty message received' );
			$this->dieWithError( 'chatbot-empty-message' );
		}
		
		$config = MediaWikiServices::getInstance()->getMainConfig();
		$apiKey = $config->get( 'ChatBotApiKey' );
		
		if ( empty( $apiKey ) ) {
			wfDebugLog( 'ChatBot', 'API key not configured' );
			$this->dieWithError( 'chatbot-api-key-not-configured' );
		}
		
		wfDebugLog( 'ChatBot', 'Calling DeepSeek API for message: ' . substr( $message, 0, 100 ) . '...' );
		
		// 调用DeepSeek API
		$response = $this->callDeepSeekAPI( $message, $apiKey, $config );
		
		wfDebugLog( 'ChatBot', 'DeepSeek API response received, error: ' . ( $response['error'] ?? 'none' ) );
		
		$this->getResult()->addValue( null, 'chatbot', $response );
	}
	
	/**
	 * 调用DeepSeek API
	 */
	private function callDeepSeekAPI( $message, $apiKey, $config ) {
		// 尝试解析域名，如果失败则使用IP地址
		$apiUrl = $this->resolveApiUrl();
		$model = $config->get( 'ChatBotModel' );
		$maxTokens = $config->get( 'ChatBotMaxTokens' );
		$temperature = $config->get( 'ChatBotTemperature' );
		
		wfDebugLog( 'ChatBot', 'DeepSeek API config - model: ' . $model . ', max_tokens: ' . $maxTokens . ', temperature: ' . $temperature );
		
		$data = [
			'model' => $model,
			'messages' => [
				[
					'role' => 'user',
					'content' => $message
				]
			],
			'max_tokens' => $maxTokens,
			'temperature' => $temperature,
			'stream' => false
		];
		
		wfDebugLog( 'ChatBot', 'DeepSeek API request data: ' . json_encode( $data ) );
		
		$ch = curl_init();
		curl_setopt( $ch, CURLOPT_URL, $apiUrl );
		curl_setopt( $ch, CURLOPT_POST, true );
		curl_setopt( $ch, CURLOPT_POSTFIELDS, json_encode( $data ) );
		// 设置HTTP头
		$headers = [
			'Content-Type: application/json',
			'Authorization: Bearer ' . $apiKey
		];
		
		// 如果使用IP地址，添加Host头
		if ( strpos( $apiUrl, '116.205.40.114' ) !== false ) {
			$headers[] = 'Host: api.deepseek.com';
		}
		
		curl_setopt( $ch, CURLOPT_HTTPHEADER, $headers );
		curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
		curl_setopt( $ch, CURLOPT_TIMEOUT, 30 );
		
		// 如果使用IP地址，跳过SSL验证
		if ( strpos( $apiUrl, '116.205.40.114' ) !== false ) {
			curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, false );
			curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, false );
			wfDebugLog( 'ChatBot', 'Using IP address, skipping SSL verification' );
		} else {
			curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, true );
			wfDebugLog( 'ChatBot', 'Using domain name, enabling SSL verification' );
		}
		
		$response = curl_exec( $ch );
		$httpCode = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$error = curl_error( $ch );
		curl_close( $ch );
		
		wfDebugLog( 'ChatBot', 'DeepSeek API HTTP response code: ' . $httpCode );
		
		if ( $error ) {
			wfDebugLog( 'ChatBot', 'DeepSeek API cURL error: ' . $error );
			return [
				'response' => '网络错误: ' . $error,
				'timestamp' => time(),
				'model' => $model,
				'error' => true
			];
		}
		
		if ( $httpCode !== 200 ) {
			wfDebugLog( 'ChatBot', 'DeepSeek API HTTP error: ' . $httpCode . ', response: ' . substr( $response, 0, 500 ) );
			return [
				'response' => 'API错误: HTTP ' . $httpCode,
				'timestamp' => time(),
				'model' => $model,
				'error' => true
			];
		}
		
		wfDebugLog( 'ChatBot', 'DeepSeek API raw response: ' . substr( $response, 0, 500 ) . '...' );
		
		$result = json_decode( $response, true );
		
		if ( !$result || !isset( $result['choices'][0]['message']['content'] ) ) {
			wfDebugLog( 'ChatBot', 'DeepSeek API response format error' );
			return [
				'response' => 'API响应格式错误',
				'timestamp' => time(),
				'model' => $model,
				'error' => true
			];
		}
		
		wfDebugLog( 'ChatBot', 'DeepSeek API success - response length: ' . strlen( $result['choices'][0]['message']['content'] ) );
		
		return [
			'response' => $result['choices'][0]['message']['content'],
			'timestamp' => time(),
			'model' => $model,
			'usage' => $result['usage'] ?? null
		];
	}
	
	/**
	 * 解析API URL，如果DNS失败则使用IP地址
	 */
	private function resolveApiUrl() {
		$domain = 'api.deepseek.com';
		$ip = '116.205.40.114';
		
		// 尝试解析域名
		$result = gethostbyname( $domain );
		
		if ( $result === $domain ) {
			// DNS解析失败，使用IP地址
			wfDebugLog( 'ChatBot', 'DNS resolution failed for ' . $domain . ', using IP: ' . $ip );
			return 'https://' . $ip . '/v1/chat/completions';
		} else {
			// DNS解析成功，使用域名
			wfDebugLog( 'ChatBot', 'DNS resolution successful for ' . $domain . ': ' . $result );
			return 'https://' . $domain . '/v1/chat/completions';
		}
	}
	
	/**
	 * 处理状态检查
	 */
	private function handleStatus() {
		wfDebugLog( 'ChatBot', 'Status check requested' );
		
		$config = MediaWikiServices::getInstance()->getMainConfig();
		
		$status = [
			'status' => 'running',
			'api_key_configured' => !empty( $config->get( 'ChatBotApiKey' ) ),
			'model' => $config->get( 'ChatBotModel' ),
			'timestamp' => time()
		];
		
		wfDebugLog( 'ChatBot', 'Status response: ' . json_encode( $status ) );
		
		$this->getResult()->addValue( null, 'status', $status );
	}
	
	public function getAllowedParams() {
		return [
			'action_type' => [
				ApiBase::PARAM_TYPE => [ 'chat', 'status' ],
				ApiBase::PARAM_DFLT => 'chat'
			],
			'message' => [
				ApiBase::PARAM_TYPE => 'string',
				ApiBase::PARAM_DFLT => ''
			]
		];
	}
	
	public function mustBePosted() {
		return true;
	}
	
	public function isWriteMode() {
		return false;
	}
	
	public function needsToken() {
		return false;
	}
	
	public function isReadMode() {
		return true;
	}
	
	public function getRequiredPermissions() {
		return [ 'chatbot-use' ];
	}
	
}