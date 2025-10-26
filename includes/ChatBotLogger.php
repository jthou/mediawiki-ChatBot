<?php
/**
 * ChatBot 统一日志系统（后端）
 * 
 * @file
 * @ingroup Extensions
 */

namespace MediaWiki\Extension\ChatBot;

use MediaWiki\MediaWikiServices;

class ChatBotLogger {
	
	/**
	 * 日志级别常量
	 */
	const LEVEL_ERROR = 'ERROR';
	const LEVEL_WARN = 'WARN';
	const LEVEL_INFO = 'INFO';
	const LEVEL_DEBUG = 'DEBUG';
	
	/**
	 * 日志目录
	 */
	private $logDir;
	
	/**
	 * 日志文件路径
	 */
	private $logFile;
	
	/**
	 * 是否启用日志
	 */
	private $enabled;
	
	/**
	 * 当前日志级别
	 */
	private $level;
	
	/**
	 * 日志实例（单例模式）
	 */
	private static $instance = null;
	
	/**
	 * 私有构造函数（单例模式）
	 */
	private function __construct() {
		// 设置日志目录 - 参考 PdfEmbed 的实现
		global $wgDebugLogFile, $IP;
		
		// 使用全局变量获取配置
		$config = MediaWikiServices::getInstance()->getMainConfig();
		
		// 设置日志文件路径 - 使用 MediaWiki 标准配置
		$this->logFile = $wgDebugLogFile ? dirname( $wgDebugLogFile ) . '/[ChatBot]_debug.log' : $IP . '/logs/[ChatBot]_debug.log';
		
		// 确保日志目录存在
		$logDir = dirname( $this->logFile );
		if ( !is_dir( $logDir ) ) {
			@mkdir( $logDir, 0755, true );
		}
		
		// 从配置读取日志设置
		$this->enabled = $config->get( 'ChatBotEnableDebugLog' ) ?? true;
		$this->level = $config->get( 'ChatBotDebugLevel' ) ?? 'INFO';
	}
	
	/**
	 * 获取单例实例
	 */
	public static function getInstance() {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}
	
	/**
	 * 格式化时间戳
	 */
	private function formatTimestamp() {
		return date( 'Y-m-d H:i:s.v' );
	}
	
	/**
	 * 格式化日志消息 - 参考 PdfEmbed 的简洁实现
	 */
	private function formatMessage( $level, $message, $data = null, $context = [] ) {
		$timestamp = date('Y-m-d H:i:s');
		$logEntry = "[$timestamp] [$level] $message";
		
		// 添加数据（如果有）
		if ( $data !== null && is_array( $data ) ) {
			$logEntry .= ' ' . json_encode( $data, JSON_UNESCAPED_UNICODE );
		}
		
		// 添加上下文信息
		if ( !empty( $context ) ) {
			$logEntry .= ' ' . json_encode( $context, JSON_UNESCAPED_UNICODE );
		}
		
		return $logEntry . "\n";
	}
	
	/**
	 * 写入日志到文件 - 参考 PdfEmbed 的简洁实现
	 */
	private function writeLog( $level, $message, $data = null, $context = [] ) {
		if ( !$this->enabled ) {
			return;
		}
		
		// 检查日志级别
		$levelPriority = [
			self::LEVEL_DEBUG => 0,
			self::LEVEL_INFO => 1,
			self::LEVEL_WARN => 2,
			self::LEVEL_ERROR => 3,
		];
		
		$currentPriority = $levelPriority[ $this->level ] ?? 1;
		$messagePriority = $levelPriority[ $level ] ?? 1;
		
		if ( $messagePriority < $currentPriority ) {
			return;
		}
		
		$logEntry = $this->formatMessage( $level, $message, $data, $context );
		
		// 直接写入文件 - 参考 PdfEmbed 的实现
		file_put_contents( $this->logFile, $logEntry, FILE_APPEND );
	}
	
	/**
	 * 记录 ERROR 级别日志
	 */
	public function error( $message, $data = null, $context = [] ) {
		$this->writeLog( self::LEVEL_ERROR, $message, $data, $context );
	}
	
	/**
	 * 记录 WARN 级别日志
	 */
	public function warn( $message, $data = null, $context = [] ) {
		$this->writeLog( self::LEVEL_WARN, $message, $data, $context );
	}
	
	/**
	 * 记录 INFO 级别日志
	 */
	public function info( $message, $data = null, $context = [] ) {
		$this->writeLog( self::LEVEL_INFO, $message, $data, $context );
	}
	
	/**
	 * 记录 DEBUG 级别日志
	 */
	public function debug( $message, $data = null, $context = [] ) {
		$this->writeLog( self::LEVEL_DEBUG, $message, $data, $context );
	}
	
	/**
	 * 记录 API 请求日志
	 */
	public function api( $action, $params = [], $result = null ) {
		$this->info(
			'API Request: ' . $action,
			[
				'action' => $action,
				'params' => $params,
				'result' => $result
			]
		);
	}
	
	/**
	 * 记录 Tool 调用日志
	 */
	public function tool( $toolName, $args = [], $result = null ) {
		$this->info(
			'Tool Call: ' . $toolName,
			[
				'tool' => $toolName,
				'arguments' => $args,
				'result' => $result
			]
		);
	}
	
	/**
	 * 记录 LLM API 调用日志
	 */
	public function llm( $provider, $model, $prompt, $response = null ) {
		$this->info(
			'LLM Call: ' . $provider . '/' . $model,
			[
				'provider' => $provider,
				'model' => $model,
				'prompt' => substr( $prompt, 0, 200 ) . '...',
				'response' => $response ? substr( $response, 0, 500 ) . '...' : null
			]
		);
	}
	
	/**
	 * 设置日志级别
	 */
	public function setLevel( $level ) {
		$this->level = $level;
	}
	
	/**
	 * 启用/禁用日志
	 */
	public function setEnabled( $enabled ) {
		$this->enabled = $enabled;
	}
	
	/**
	 * 获取日志文件路径
	 */
	public function getLogFile() {
		return $this->logFile;
	}
}

