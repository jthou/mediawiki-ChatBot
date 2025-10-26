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
	
	private $streamData = '';
	private $streamComplete = false;
	private $logger;
	private $logFile;
	
	public function execute() {
		// 使用 MediaWiki 配置获取日志文件路径
		global $IP;
		$logDir = $IP . '/logs';
		if ( !is_dir( $logDir ) ) {
			@mkdir( $logDir, 0777, true );
		}
		$this->logFile = $logDir . '/[ChatBot]_debug.log';
		
		$params = $this->extractRequestParams();
		$action = $params['action_type'] ?? 'chat';
		$user = $this->getUser()->getName();
		
		// 记录 API 调用
		$logEntry = '[' . date('Y-m-d H:i:s') . '] [INFO] API called - action: ' . $action . ', user: ' . $user . "\n";
		@file_put_contents( $this->logFile, $logEntry, FILE_APPEND | LOCK_EX );
		
		// 检查用户权限（只有chat action需要权限）
		if ( $action === 'chat' && !$this->getUser()->isAllowed( 'chatbot-use' ) ) {
			wfDebugLog( 'ChatBot', 'Permission denied for user: ' . $this->getUser()->getName() );
			$this->dieWithError( 'chatbot-permission-denied' );
		}
		
		switch ( $action ) {
			case 'chat':
				file_put_contents( $this->logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Calling handleChat' . "\n", FILE_APPEND | LOCK_EX );
				$this->handleChat( $params );
				break;
			case 'status':
				file_put_contents( $this->logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Calling handleStatus' . "\n", FILE_APPEND );
				$this->handleStatus();
				break;
			case 'logs':
				file_put_contents( $this->logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Calling handleLogs' . "\n", FILE_APPEND );
				$this->handleLogs( $params );
				break;
			case 'tools':
				file_put_contents( $this->logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Calling handleTools' . "\n", FILE_APPEND );
				$this->handleTools();
				break;
			case 'call_tool':
				file_put_contents( $this->logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Calling handleCallTool' . "\n", FILE_APPEND );
				$this->handleCallTool( $params );
				break;
			default:
				wfDebugLog( 'ChatBot', 'Invalid action: ' . $action );
				file_put_contents( $this->logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] Invalid action: ' . $action . "\n", FILE_APPEND );
				$this->dieWithError( 'chatbot-invalid-action' );
		}
	}
	
	/**
	 * 处理聊天请求
	 */
	private function handleChat( $params ) {
		// 使用 MediaWiki 配置获取日志文件路径
		global $IP;
		$logDir = $IP . '/logs';
		if ( !is_dir( $logDir ) ) {
			@mkdir( $logDir, 0777, true );
		}
		$logFile = $logDir . '/[ChatBot]_debug.log';
		
		$message = $params['message'] ?? '';
		$stream = $params['stream'] ?? true; // 默认启用流式模式
		$provider = $params['provider'] ?? null; // 前端传递的提供商
		$model = $params['model'] ?? null; // 前端传递的模型
		$toolCallsEnabled = $params['tool_calls_enabled'] ?? false; // 是否启用 tool calls
		
		// 解析 tools JSON 字符串
		$toolsJson = $params['tools'] ?? '[]';
		
		// 记录原始 tools JSON
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Raw tools JSON length: ' . strlen( $toolsJson ) . "\n", FILE_APPEND );
		
		// 尝试解析 JSON
		$tools = json_decode( $toolsJson, true );
		
		// 检查 JSON 解析结果
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] JSON decode error: ' . json_last_error_msg() . ', input: ' . substr( $toolsJson, 0, 200 ) . "\n", FILE_APPEND );
			$tools = [];
		}
		
		// 确保 $tools 是数组
		if ( !is_array( $tools ) ) {
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [WARN] Tools is not an array, forcing to empty array' . "\n", FILE_APPEND );
			$tools = [];
		}
		
		// 直接写入日志（包含 tools 信息）
		$logEntry = '[' . date('Y-m-d H:i:s') . '] [INFO] Chat request - message_length: ' . strlen( $message ) 
			. ', stream: ' . ( $stream ? 'true' : 'false' ) 
			. ', provider: ' . ( $provider ?? 'default' ) 
			. ', model: ' . ( $model ?? 'default' )
			. ', tool_calls_enabled: ' . ( $toolCallsEnabled ? 'true' : 'false' )
			. ', tools_count: ' . count( $tools )
			. ', tools_is_array: ' . ( is_array( $tools ) ? 'true' : 'false' ) . "\n";
		file_put_contents( $logFile, $logEntry, FILE_APPEND );
		
		// 详细日志 tools 信息
		if ( $toolCallsEnabled && count( $tools ) > 0 ) {
			$toolNames = [];
			foreach ( $tools as $tool ) {
				if ( isset( $tool['function']['name'] ) ) {
					$toolNames[] = $tool['function']['name'];
				}
			}
			$toolsLog = '[' . date('Y-m-d H:i:s') . '] [INFO] Tools enabled - tool names: ' . json_encode( $toolNames ) . "\n";
			file_put_contents( $logFile, $toolsLog, FILE_APPEND );
		}
		
		// 记录聊天日志（保留原有的日志记录功能）
		$this->logChatRequest( $message, $provider, $model, $stream );
		
		if ( empty( $message ) ) {
			wfDebugLog( 'ChatBot', 'Empty message received' );
			$this->dieWithError( 'chatbot-empty-message' );
		}
		
		$config = MediaWikiServices::getInstance()->getMainConfig();
		
		// 如果前端没有指定提供商，使用默认值
		if ( empty( $provider ) ) {
			$provider = 'deepseek'; // 默认使用DeepSeek
		}
		
		wfDebugLog( 'ChatBot', 'Using AI provider: ' . $provider );
		
		// 根据提供商调用相应的API
		$response = null;
		
		switch ( $provider ) {
			case 'zhipuai':
				$apiKey = $config->get( 'ChatBotZhipuAiApiKey' );
				if ( empty( $apiKey ) ) {
					wfDebugLog( 'ChatBot', 'ZhipuAI API key not configured' );
					file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] ZhipuAI API key not configured' . "\n", FILE_APPEND );
					$this->dieWithError( 'chatbot-api-key-not-configured' );
				}
				wfDebugLog( 'ChatBot', 'Calling ZhipuAI API for message: ' . substr( $message, 0, 100 ) . '...' );
				file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Calling ZhipuAI API' . "\n", FILE_APPEND );
				$response = $this->callZhipuAiAPI( $message, $apiKey, $config, $stream, $model, $toolCallsEnabled, $tools );
				break;
			case 'deepseek':
			default:
				$apiKey = $config->get( 'ChatBotDeepSeekApiKey' );
				if ( empty( $apiKey ) ) {
					wfDebugLog( 'ChatBot', 'DeepSeek API key not configured' );
					file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] DeepSeek API key not configured' . "\n", FILE_APPEND );
					$this->dieWithError( 'chatbot-api-key-not-configured' );
				}
				wfDebugLog( 'ChatBot', 'Calling DeepSeek API for message: ' . substr( $message, 0, 100 ) . '...' );
				file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Calling DeepSeek API' . "\n", FILE_APPEND );
				$response = $this->callDeepSeekAPI( $message, $apiKey, $config, $stream, $model, $toolCallsEnabled, $tools );
				break;
		}
		
		wfDebugLog( 'ChatBot', 'API response received, error: ' . ( $response['error'] ?? 'none' ) );
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] API response - error: ' . ( $response['error'] ?? 'none' ) . ', has_response: ' . ( isset( $response['response'] ) ? 'yes' : 'no' ) . "\n", FILE_APPEND );
		
		// 记录聊天响应日志
		$this->logChatResponse( $response, $provider, $model );
		
		$this->getResult()->addValue( null, 'chatbot', $response );
	}
	
	/**
	 * 调用ZhipuAI API
	 */
	private function callZhipuAiAPI( $message, $apiKey, $config, $stream = true, $frontendModel = null, $toolCallsEnabled = false, $tools = [] ) {
		// 增加PHP执行时间限制
		set_time_limit( 150 );
		
		global $IP;
		$logFile = $IP . '/logs/[ChatBot]_debug.log';
		
		// 记录调用信息
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] callZhipuAiAPI - tool_calls_enabled: ' . ( $toolCallsEnabled ? 'true' : 'false' ) . ', tools_count: ' . count( $tools ) . "\n", FILE_APPEND );
		
		$model = $frontendModel ?: 'glm-4.6'; // 默认使用ZhipuAI模型
		$maxTokens = 4000; // 增加token限制
		$temperature = 0.7; // 默认值
		
		wfDebugLog( 'ChatBot', 'ZhipuAI API config - model: ' . $model . ', max_tokens: ' . $maxTokens . ', temperature: ' . $temperature );
		wfDebugLog( 'ChatBot', 'ZhipuAI API URL: https://open.bigmodel.cn/api/paas/v4/chat/completions' );
		
		$data = [
			'model' => $model,
			'messages' => [
				[
					'role' => 'system',
					'content' => '你是一个有用的AI助手。'
				],
				[
					'role' => 'user',
					'content' => $message
				]
			],
			'max_tokens' => $maxTokens,
			'temperature' => $temperature,
			'stream' => $stream
		];
		
		// 如果启用 tools 且 tools 不为空，添加到请求中
		// 注意：tools 仅在非流式模式下支持
		if ( $toolCallsEnabled && count( $tools ) > 0 ) {
			if ( $stream ) {
				file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [WARN] Tools with stream mode not supported by ZhipuAI API, disabling stream' . "\n", FILE_APPEND );
				// 禁用流式模式
				$data['stream'] = false;
				$stream = false;
			}
			
			$data['tools'] = $tools;
			
			// 提取工具名称
			$toolNames = [];
			foreach ( $tools as $tool ) {
				if ( isset( $tool['function']['name'] ) ) {
					$toolNames[] = $tool['function']['name'];
				}
			}
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Adding tools to ZhipuAI API request' . "\n", FILE_APPEND );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tool names: ' . json_encode( $toolNames ) . "\n", FILE_APPEND );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tools data size: ' . strlen( json_encode( $tools ) ) . " bytes\n", FILE_APPEND );
		} else {
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tools NOT added to ZhipuAI API request - toolCallsEnabled: ' . ( $toolCallsEnabled ? 'true' : 'false' ) . ', tools_count: ' . count( $tools ) . "\n", FILE_APPEND );
		}
		
		// 记录请求数据大小
		$requestSize = strlen( json_encode( $data ) );
		wfDebugLog( 'ChatBot', 'ZhipuAI API request data size: ' . $requestSize . ' bytes' );
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] ZhipuAI API request data size: ' . $requestSize . ' bytes' . "\n", FILE_APPEND );
		
		$ch = curl_init();
		curl_setopt( $ch, CURLOPT_URL, 'https://open.bigmodel.cn/api/paas/v4/chat/completions' );
		curl_setopt( $ch, CURLOPT_POST, true );
		curl_setopt( $ch, CURLOPT_POSTFIELDS, json_encode( $data ) );
		curl_setopt( $ch, CURLOPT_HTTPHEADER, [
			'Content-Type: application/json',
			'Authorization: Bearer ' . $apiKey
		] );
		curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
		curl_setopt( $ch, CURLOPT_TIMEOUT, 120 );
		curl_setopt( $ch, CURLOPT_CONNECTTIMEOUT, 30 );
		
		if ( $stream ) {
			curl_setopt( $ch, CURLOPT_WRITEFUNCTION, [ $this, 'streamCallback' ] );
		}
		
		curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, true );
		
		if ( $stream ) {
			// 流式模式：初始化流式响应数据
			$this->streamData = '';
			$this->streamComplete = false;
		}
		
		$response = curl_exec( $ch );
		$httpCode = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$error = curl_error( $ch );
		curl_close( $ch );
		
		wfDebugLog( 'ChatBot', 'ZhipuAI API HTTP response code: ' . $httpCode );
		
		if ( $error ) {
			wfDebugLog( 'ChatBot', 'ZhipuAI API cURL error: ' . $error );
			return [
				'response' => '网络错误: ' . $error,
				'timestamp' => time(),
				'model' => $model,
				'error' => true
			];
		}
		
		if ( $httpCode !== 200 ) {
			$responseData = $stream ? $this->streamData : $response;
			wfDebugLog( 'ChatBot', 'ZhipuAI API HTTP error: ' . $httpCode . ', response: ' . substr( $responseData, 0, 500 ) );
			$errorMsg = 'API错误: HTTP ' . $httpCode;
			if ( !empty( $responseData ) ) {
				$errorMsg .= ' - ' . substr( $responseData, 0, 200 );
			}
			return [
				'response' => $errorMsg,
				'timestamp' => time(),
				'model' => $model,
				'error' => true
			];
		}
		
		if ( $stream ) {
			// 流式模式：返回流式数据
			wfDebugLog( 'ChatBot', 'ZhipuAI API stream completed - total length: ' . strlen( $this->streamData ) );
			return [
				'response' => $this->streamData,
				'timestamp' => time(),
				'model' => $model,
				'stream' => true
			];
		} else {
			// 非流式模式：解析JSON响应
			wfDebugLog( 'ChatBot', 'ZhipuAI API raw response: ' . substr( $response, 0, 500 ) . '...' );
			
			$result = json_decode( $response, true );
			
			if ( !$result || !isset( $result['choices'][0]['message']['content'] ) ) {
				wfDebugLog( 'ChatBot', 'ZhipuAI API response format error' );
				return [
					'response' => 'API响应格式错误',
					'timestamp' => time(),
					'model' => $model,
					'error' => true
				];
			}
			
			wfDebugLog( 'ChatBot', 'ZhipuAI API success - response length: ' . strlen( $result['choices'][0]['message']['content'] ) );
			
			return [
				'response' => $result['choices'][0]['message']['content'],
				'timestamp' => time(),
				'model' => $model,
				'usage' => $result['usage'] ?? null,
				'stream' => false
			];
		}
	}
	
	/**
	 * 调用DeepSeek API
	 */
	private function callDeepSeekAPI( $message, $apiKey, $config, $stream = true, $frontendModel = null, $toolCallsEnabled = false, $tools = [] ) {
		// 增加PHP执行时间限制
		set_time_limit( 150 );
		
		global $IP;
		$logFile = $IP . '/logs/[ChatBot]_debug.log';
		
		// 记录调用信息
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] callDeepSeekAPI - tool_calls_enabled: ' . ( $toolCallsEnabled ? 'true' : 'false' ) . ', tools_count: ' . count( $tools ) . "\n", FILE_APPEND );
		
		// 尝试解析域名，如果失败则使用IP地址
		$apiUrl = $this->resolveApiUrl();
		$model = $frontendModel ?: 'deepseek-chat'; // 默认使用DeepSeek模型
		$maxTokens = 4000; // 增加token限制
		$temperature = 0.7; // 默认值
		
		// 使用新的日志系统（如果有）
		if ( $this->logger ) {
			try {
				$this->logger->info( 'Calling DeepSeek API', [
					'model' => $model,
					'max_tokens' => $maxTokens,
					'temperature' => $temperature,
					'stream' => $stream,
					'url' => $apiUrl,
					'tool_calls_enabled' => $toolCallsEnabled,
					'tools_count' => count( $tools )
				] );
			} catch ( \Exception $e ) {
				// 忽略日志错误
			}
		}
		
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
			'stream' => $stream
		];
		
		// 如果启用 tools 且 tools 不为空，添加到请求中
		// 注意：tools 仅在非流式模式下支持
		if ( $toolCallsEnabled && count( $tools ) > 0 ) {
			if ( $stream ) {
				file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [WARN] Tools with stream mode not supported by DeepSeek API, disabling stream' . "\n", FILE_APPEND );
				// 禁用流式模式
				$data['stream'] = false;
				$stream = false;
			}
			
			$data['tools'] = $tools;
			
			// 提取工具名称
			$toolNames = [];
			foreach ( $tools as $tool ) {
				if ( isset( $tool['function']['name'] ) ) {
					$toolNames[] = $tool['function']['name'];
				}
			}
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Adding tools to DeepSeek API request' . "\n", FILE_APPEND );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tool names: ' . json_encode( $toolNames ) . "\n", FILE_APPEND );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tools data size: ' . strlen( json_encode( $tools ) ) . " bytes\n", FILE_APPEND );
		} else {
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tools NOT added to DeepSeek API request - toolCallsEnabled: ' . ( $toolCallsEnabled ? 'true' : 'false' ) . ', tools_count: ' . count( $tools ) . "\n", FILE_APPEND );
		}
		
		// 记录请求数据大小（避免记录完整 tools 数据，太大）
		$requestSize = strlen( json_encode( $data ) );
		wfDebugLog( 'ChatBot', 'DeepSeek API request data size: ' . $requestSize . ' bytes' );
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] DeepSeek API request data size: ' . $requestSize . ' bytes' . "\n", FILE_APPEND );
		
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
		curl_setopt( $ch, CURLOPT_TIMEOUT, 120 );
		curl_setopt( $ch, CURLOPT_CONNECTTIMEOUT, 30 );
		
		if ( $stream ) {
			curl_setopt( $ch, CURLOPT_WRITEFUNCTION, [ $this, 'streamCallback' ] );
		}
		
		// 如果使用IP地址，跳过SSL验证
		if ( strpos( $apiUrl, '116.205.40.114' ) !== false ) {
			curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, false );
			curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, false );
			wfDebugLog( 'ChatBot', 'Using IP address, skipping SSL verification' );
		} else {
			curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, true );
			wfDebugLog( 'ChatBot', 'Using domain name, enabling SSL verification' );
		}
		
		if ( $stream ) {
			// 流式模式：初始化流式响应数据
			$this->streamData = '';
			$this->streamComplete = false;
		}
		
		// 记录即将执行 cURL
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Executing cURL request' . "\n", FILE_APPEND );
		
		$response = curl_exec( $ch );
		$httpCode = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$contentType = curl_getinfo( $ch, CURLINFO_CONTENT_TYPE );
		$error = curl_error( $ch );
		$errorCode = curl_errno( $ch );
		
		// 记录响应详情
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] cURL result - HTTP code: ' . $httpCode . ', response_length: ' . strlen( $response ) . ', error: ' . ( $error ?: 'none' ) . ', error_code: ' . $errorCode . ', content_type: ' . ( $contentType ?: 'unknown' ) . "\n", FILE_APPEND );
		
		// 如果是错误响应，记录详情
		if ( $httpCode !== 200 ) {
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] HTTP error response: ' . substr( $response, 0, 1000 ) . "\n", FILE_APPEND );
		}
		
		curl_close( $ch );
		
		wfDebugLog( 'ChatBot', 'DeepSeek API HTTP response code: ' . $httpCode );
		wfDebugLog( 'ChatBot', 'DeepSeek API response length: ' . strlen( $response ) );
		
		if ( $error ) {
			wfDebugLog( 'ChatBot', 'DeepSeek API cURL error: ' . $error );
			wfDebugLog( 'ChatBot', 'DeepSeek API cURL error code: ' . $errorCode );
			return [
				'response' => '网络错误: ' . $error,
				'timestamp' => time(),
				'model' => $model,
				'error' => true
			];
		}
		
		if ( $httpCode !== 200 ) {
			$responseData = $stream ? $this->streamData : $response;
			
			// 详细记录错误响应
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] DeepSeek API HTTP error code: ' . $httpCode . "\n", FILE_APPEND );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] Response data: ' . $responseData . "\n", FILE_APPEND );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] Request data (first 500 chars): ' . substr( json_encode( $data ), 0, 500 ) . "\n", FILE_APPEND );
			
			wfDebugLog( 'ChatBot', 'DeepSeek API HTTP error: ' . $httpCode . ', response: ' . substr( $responseData, 0, 500 ) );
			
			return [
				'response' => 'API错误: HTTP ' . $httpCode . ' - ' . ( $responseData ?: 'No response' ),
				'timestamp' => time(),
				'model' => $model,
				'error' => true
			];
		}
		
		if ( $stream ) {
			// 流式模式：返回流式数据
			wfDebugLog( 'ChatBot', 'DeepSeek API stream completed - total length: ' . strlen( $this->streamData ) );
			
			// 使用新的日志系统（如果有）
			if ( $this->logger ) {
				try {
					$this->logger->info( 'DeepSeek API stream completed', [
						'model' => $model,
						'response_length' => strlen( $this->streamData ),
						'stream' => true
					] );
				} catch ( \Exception $e ) {
					// 忽略日志错误
				}
			}
			
			return [
				'response' => $this->streamData,
				'timestamp' => time(),
				'model' => $model,
				'stream' => true
			];
		} else {
			// 非流式模式：解析JSON响应
			wfDebugLog( 'ChatBot', 'DeepSeek API raw response: ' . substr( $response, 0, 500 ) . '...' );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] DeepSeek API raw response length: ' . strlen( $response ) . "\n", FILE_APPEND );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] DeepSeek API full response: ' . $response . "\n", FILE_APPEND );
			
			$result = json_decode( $response, true );
			
			// 记录解析后的结果
			if ( $result ) {
				file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Parsed result keys: ' . json_encode( array_keys( $result ) ) . "\n", FILE_APPEND );
				if ( isset( $result['choices'][0]['message'] ) ) {
					file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Message keys: ' . json_encode( array_keys( $result['choices'][0]['message'] ) ) . "\n", FILE_APPEND );
					
					// 检查是否有 tool_calls
					if ( isset( $result['choices'][0]['message']['tool_calls'] ) ) {
						file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tool calls detected: ' . count( $result['choices'][0]['message']['tool_calls'] ) . "\n", FILE_APPEND );
						file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tool calls: ' . json_encode( $result['choices'][0]['message']['tool_calls'] ) . "\n", FILE_APPEND );
					}
				}
			}
			
			// 检查是否有 content
			if ( !$result || !isset( $result['choices'][0]['message'] ) ) {
				wfDebugLog( 'ChatBot', 'DeepSeek API response format error - no message' );
				
				file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] No message in response' . "\n", FILE_APPEND );
				
				return [
					'response' => 'API响应格式错误 - 无消息内容',
					'timestamp' => time(),
					'model' => $model,
					'error' => true
				];
			}
			
			$message = $result['choices'][0]['message'];
			$responseContent = '';
			
			// 如果 LLM 返回了 tool_calls，需要执行工具
			if ( isset( $message['tool_calls'] ) && count( $message['tool_calls'] ) > 0 ) {
				file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tool calls detected - count: ' . count( $message['tool_calls'] ) . "\n", FILE_APPEND );
				
				// 执行每个工具调用
				$toolResults = [];
				foreach ( $message['tool_calls'] as $toolCall ) {
					$toolName = $toolCall['function']['name'];
					$toolArgs = json_decode( $toolCall['function']['arguments'], true );
					
					file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Executing tool: ' . $toolName . ', args: ' . json_encode( $toolArgs ) . "\n", FILE_APPEND );
					
					$toolResult = \MediaWiki\Extension\ChatBot\ApiChatBotTools::executeTool( $toolName, $toolArgs ?? [] );
					$toolResults[] = $toolResult;
					
					file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Tool result: ' . json_encode( $toolResult ) . "\n", FILE_APPEND );
				}
				
				// 格式化工具执行结果为用户友好的格式
				$responseContent = $this->formatToolResults( $toolResults, $message['tool_calls'] );
			} elseif ( isset( $message['content'] ) ) {
				$responseContent = $message['content'];
			}
			
			if ( empty( $responseContent ) ) {
				file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [ERROR] Empty response content, message keys: ' . json_encode( array_keys( $message ) ) . "\n", FILE_APPEND );
				
				return [
					'response' => 'API返回了空响应',
					'timestamp' => time(),
					'model' => $model,
					'error' => true
				];
			}
			
			wfDebugLog( 'ChatBot', 'DeepSeek API success - response length: ' . strlen( $responseContent ) );
			file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Response content length: ' . strlen( $responseContent ) . "\n", FILE_APPEND );
			
			// 使用新的日志系统记录成功（如果有）
			if ( $this->logger ) {
				try {
					$this->logger->info( 'DeepSeek API call success', [
						'model' => $model,
						'response_length' => strlen( $responseContent ),
						'usage' => $result['usage'] ?? null,
						'stream' => false
					] );
				} catch ( \Exception $e ) {
					// 忽略日志错误
				}
			}
			
			return [
				'response' => $responseContent,
				'timestamp' => time(),
				'model' => $model,
				'usage' => $result['usage'] ?? null,
				'stream' => false
			];
		}
	}
	
	/**
	 * 流式响应回调函数
	 */
	public function streamCallback( $ch, $data ) {
		$lines = explode( "\n", $data );
		
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( empty( $line ) || !str_starts_with( $line, 'data: ' ) ) {
				continue;
			}
			
			$json = substr( $line, 6 ); // 移除 'data: ' 前缀
			
			if ( $json === '[DONE]' ) {
				$this->streamComplete = true;
				continue;
			}
			
			$result = json_decode( $json, true );
			if ( $result && isset( $result['choices'][0]['delta']['content'] ) ) {
				$content = $result['choices'][0]['delta']['content'];
				$this->streamData .= $content;
				wfDebugLog( 'ChatBot', 'Stream chunk received: ' . strlen( $content ) . ' chars, total: ' . strlen( $this->streamData ) );
			}
		}
		
		return strlen( $data );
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
		
		// 记录状态检查
		global $wgDebugLogFile, $IP;
		$logFile = $wgDebugLogFile ? dirname( $wgDebugLogFile ) . '/[ChatBot]_debug.log' : $IP . '/logs/[ChatBot]_debug.log';
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Status check requested' . "\n", FILE_APPEND );
		
		$status = [
			'status' => 'running',
			'deepseek_configured' => !empty( $config->get( 'ChatBotDeepSeekApiKey' ) ),
			'zhipuai_configured' => !empty( $config->get( 'ChatBotZhipuAiApiKey' ) ),
			'model' => $config->get( 'ChatBotModel' ),
			'timestamp' => time()
		];
		
		wfDebugLog( 'ChatBot', 'Status response: ' . json_encode( $status ) );
		file_put_contents( $logFile, '[' . date('Y-m-d H:i:s') . '] [INFO] Status response: ' . json_encode( $status ) . "\n", FILE_APPEND );
		
		$this->getResult()->addValue( null, 'status', $status );
	}
	
	/**
	 * 处理日志查看请求
	 */
	private function handleLogs( $params ) {
		$limit = $params['limit'] ?? 50;
		$user = $params['user'] ?? null;
		
		global $IP;
		$logFile = $IP . '/logs/chatbot_conversations.log';
		$logs = [];
		
		if ( file_exists( $logFile ) ) {
			$lines = file( $logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
			$lines = array_reverse( $lines ); // 最新的在前
			
			foreach ( $lines as $line ) {
				$logData = json_decode( $line, true );
				if ( $logData ) {
					// 如果指定了用户，只显示该用户的日志
					if ( $user && $logData['user'] !== $user ) {
						continue;
					}
					$logs[] = $logData;
					if ( count( $logs ) >= $limit ) {
						break;
					}
				}
			}
		}
		
		$this->getResult()->addValue( null, 'logs', $logs );
	}
	
	public function getAllowedParams() {
		return [
			'action_type' => [
				ApiBase::PARAM_TYPE => [ 'chat', 'status', 'logs', 'tools', 'call_tool' ],
				ApiBase::PARAM_DFLT => 'chat'
			],
			'message' => [
				ApiBase::PARAM_TYPE => 'string',
				ApiBase::PARAM_DFLT => ''
			],
			'stream' => [
				ApiBase::PARAM_TYPE => 'boolean',
				ApiBase::PARAM_DFLT => true
			],
			'provider' => [
				ApiBase::PARAM_TYPE => [ 'deepseek', 'zhipuai', '' ],
				ApiBase::PARAM_DFLT => ''
			],
			'model' => [
				ApiBase::PARAM_TYPE => 'string',
				ApiBase::PARAM_DFLT => ''
			],
			'tool_calls_enabled' => [
				ApiBase::PARAM_TYPE => 'boolean',
				ApiBase::PARAM_DFLT => false
			],
			'tools' => [
				ApiBase::PARAM_TYPE => 'string', // JSON 字符串格式
				ApiBase::PARAM_DFLT => '[]'
			],
			'limit' => [
				ApiBase::PARAM_TYPE => 'integer',
				ApiBase::PARAM_DFLT => 50
			],
			'user' => [
				ApiBase::PARAM_TYPE => 'string',
				ApiBase::PARAM_DFLT => ''
			],
			'tool_name' => [
				ApiBase::PARAM_TYPE => 'string',
				ApiBase::PARAM_DFLT => ''
			],
			'arguments' => [
				ApiBase::PARAM_TYPE => 'string',
				ApiBase::PARAM_DFLT => ''
			]
		];
	}
	
	public function mustBePosted() {
		$action = $this->getMain()->getVal( 'action_type', 'chat' );
		return $action === 'chat';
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
		return [];
	}
	
	/**
	 * 记录聊天请求日志
	 */
	private function logChatRequest( $message, $provider, $model, $stream ) {
		$user = $this->getUser();
		$timestamp = date( 'Y-m-d H:i:s' );
		$logData = [
			'timestamp' => $timestamp,
			'user' => $user->getName(),
			'action' => 'request',
			'provider' => $provider ?? 'default',
			'model' => $model ?? 'default',
			'stream' => $stream ? 'true' : 'false',
			'message_length' => strlen( $message ),
			'message' => $message
		];
		
		$this->writeChatLog( $logData );
	}
	
	/**
	 * 记录聊天响应日志
	 */
	private function logChatResponse( $response, $provider, $model ) {
		$user = $this->getUser();
		$timestamp = date( 'Y-m-d H:i:s' );
		$logData = [
			'timestamp' => $timestamp,
			'user' => $user->getName(),
			'action' => 'response',
			'provider' => $provider ?? 'default',
			'model' => $model ?? 'default',
			'response_length' => strlen( $response['response'] ?? '' ),
			'response' => $response['response'] ?? '',
			'error' => $response['error'] ?? false,
			'stream' => $response['stream'] ?? false
		];
		
		$this->writeChatLog( $logData );
	}
	
	/**
	 * 写入聊天日志到文件
	 */
	private function writeChatLog( $logData ) {
		global $IP;
		$logDir = $IP . '/logs';
		if ( !is_dir( $logDir ) ) {
			@mkdir( $logDir, 0777, true );
		}
		$logFile = $logDir . '/chatbot_conversations.log';
		$logLine = json_encode( $logData, JSON_UNESCAPED_UNICODE ) . "\n";
		@file_put_contents( $logFile, $logLine, FILE_APPEND | LOCK_EX );
	}
	
	/**
	 * 处理获取 tools 定义列表
	 */
	private function handleTools() {
		wfDebugLog( 'ChatBot', 'Tools definition requested' );
		
		$tools = \MediaWiki\Extension\ChatBot\ApiChatBotTools::getToolsDefinition();
		
		$this->getResult()->addValue( null, 'tools', $tools );
	}
	
	/**
	 * 处理调用工具
	 */
	private function handleCallTool( $params ) {
		$toolName = $params['tool_name'] ?? '';
		$arguments = $params['arguments'] ?? [];
		
		wfDebugLog( 'ChatBot', 'Tool called: ' . $toolName . ', arguments: ' . json_encode( $arguments ) );
		
		if ( empty( $toolName ) ) {
			$this->dieWithError( 'chatbot-tool-name-required' );
		}
		
		// 解析 JSON 字符串参数
		if ( is_string( $arguments ) ) {
			$arguments = json_decode( $arguments, true );
			if ( $arguments === null ) {
				$this->dieWithError( 'chatbot-invalid-arguments' );
			}
		}
		
		$result = \MediaWiki\Extension\ChatBot\ApiChatBotTools::executeTool( $toolName, $arguments );
		
		wfDebugLog( 'ChatBot', 'Tool result: ' . json_encode( $result ) );
		
		$this->getResult()->addValue( null, 'tool_result', $result );
	}
	
	/**
	 * 格式化工具执行结果为用户友好的格式
	 */
	private function formatToolResults( $toolResults, $toolCalls ) {
		$output = "";
		
		foreach ( $toolCalls as $index => $toolCall ) {
			$toolName = $toolCall['function']['name'];
			$toolArgs = json_decode( $toolCall['function']['arguments'], true );
			$toolResult = $toolResults[$index] ?? [];
			
			// 根据不同的工具和结果类型格式化
			switch ( $toolName ) {
				case 'get_page_content':
					if ( isset( $toolResult['title'] ) && isset( $toolResult['content'] ) ) {
						$output .= "页面：{$toolResult['title']}\n\n";
						$content = html_entity_decode( $toolResult['content'], ENT_QUOTES | ENT_HTML401, 'UTF-8' );
						$output .= $content . "\n";
					} else {
						$output .= "未找到页面内容\n";
					}
					break;
					
				case 'get_page_rendered':
					if ( isset( $toolResult['title'] ) && isset( $toolResult['rendered'] ) ) {
						$output .= "页面：{$toolResult['title']}\n\n";
						$output .= "渲染内容已获取（HTML格式）\n";
					} else {
						$output .= "未找到渲染内容\n";
					}
					break;
					
				case 'search_pages':
					if ( isset( $toolResult['results'] ) && !empty( $toolResult['results'] ) ) {
						$output .= "找到 " . count( $toolResult['results'] ) . " 个页面：\n";
						foreach ( $toolResult['results'] as $item ) {
							$title = $item['title'] ?? '';
							$url = $item['url'] ?? '';
							if ( $url ) {
								$output .= "• {$title}\n";
							} else {
								$output .= "• {$title}\n";
							}
						}
					} else {
						$output .= "未找到匹配的页面\n";
					}
					break;
					
				case 'get_categories':
				case 'get_all_categories':
					if ( isset( $toolResult['categories'] ) && !empty( $toolResult['categories'] ) ) {
						$output .= "分类标签：\n";
						foreach ( $toolResult['categories'] as $cat ) {
							$output .= "• {$cat}\n";
						}
					} else {
						$output .= "未找到分类\n";
					}
					break;
					
				case 'get_recent_changes':
					if ( isset( $toolResult['changes'] ) && !empty( $toolResult['changes'] ) ) {
						$output .= "最近更改（最近 " . count( $toolResult['changes'] ) . " 条）：\n";
						foreach ( array_slice( $toolResult['changes'], 0, 10 ) as $change ) {
							$title = $change['title'] ?? '';
							$user = $change['user'] ?? '';
							$timestamp = $change['timestamp'] ?? '';
							$output .= "• {$title} - {$user} ({$timestamp})\n";
						}
					} else {
						$output .= "暂无最近更改\n";
					}
					break;
					
				case 'get_user_info':
					if ( isset( $toolResult['user'] ) ) {
						$output .= "用户：{$toolResult['user']['name']}\n";
						if ( isset( $toolResult['user']['groups'] ) && !empty( $toolResult['user']['groups'] ) ) {
							$output .= "用户组：" . implode( ', ', $toolResult['user']['groups'] ) . "\n";
						}
					}
					break;
					
				case 'get_all_pages':
					if ( isset( $toolResult['pages'] ) && !empty( $toolResult['pages'] ) ) {
						$total = $toolResult['total'] ?? count( $toolResult['pages'] );
						$output .= "找到 {$total} 个页面：\n";
						foreach ( $toolResult['pages'] as $page ) {
							$output .= "• {$page}\n";
						}
					} else {
						$output .= "未找到页面\n";
					}
					break;
					
				default:
					// 其他工具，简单显示
					if ( !empty( $toolResult ) ) {
						$output .= json_encode( $toolResult, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
					}
			}
			
			$output .= "\n";
		}
		
		return trim( $output );
	}
	
}