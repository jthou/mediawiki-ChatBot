<?php
/**
 * Special:ChatBot - ChatBot特殊页面
 * 
 * @file
 * @ingroup Extensions
 */

namespace MediaWiki\Extension\ChatBot;

use SpecialPage;
use Html;
use MediaWiki\MediaWikiServices;

class SpecialChatBot extends SpecialPage {
	
	public function __construct() {
		parent::__construct( 'ChatBot' );
	}
	
	/**
	 * 执行特殊页面
	 */
	public function execute( $par ) {
		$request = $this->getRequest();
		$output = $this->getOutput();
		$user = $this->getUser();
		
		// 设置页面标题
		$this->setHeaders();
		$output->setPageTitle( $this->msg( 'chatbot-title' ) );
		
		// 检查权限
		if ( !$user->isAllowed( 'chatbot-use' ) ) {
			$output->addWikiMsg( 'chatbot-permission-denied' );
			return;
		}
		
		// 添加ChatBot模块
		$output->addModules( 'ext.chatbot' );
		
		// 获取配置
		$config = MediaWikiServices::getInstance()->getMainConfig();
		$chatbotConfig = [
			'deepseek_api_key' => $config->get( 'ChatBotDeepSeekApiKey' ),
			'zhipuai_api_key' => $config->get( 'ChatBotZhipuAiApiKey' )
		];
		
		// 添加配置变量
		$output->addJsConfigVars( [
			'wgChatBotConfig' => $chatbotConfig
		] );
		
		// 检查API Key
		$hasApiKey = !empty( $config->get( 'ChatBotDeepSeekApiKey' ) ) || !empty( $config->get( 'ChatBotZhipuAiApiKey' ) );
		
		if ( !$hasApiKey ) {
			$output->addWikiMsg( 'chatbot-api-key-not-configured' );
			return;
		}
		
		// 输出ChatBot界面
		$this->outputChatBotInterface();
	}
	
	/**
	 * 输出ChatBot界面
	 */
	private function outputChatBotInterface() {
		$output = $this->getOutput();
		
		$html = Html::openElement( 'div', [ 'id' => 'chatbot-container', 'class' => 'chatbot-special-page' ] );
		
		// 标题
		$html .= Html::element( 'h2', [], $this->msg( 'chatbot-title' )->text() );
		
		// ChatBot对话框
		$html .= Html::openElement( 'div', [ 'id' => 'chatbot-dialog', 'class' => 'chatbot-dialog' ] );
		
		// 消息区域
		$html .= Html::openElement( 'div', [ 'id' => 'chatbot-messages', 'class' => 'chatbot-messages' ] );
		$html .= Html::element( 'div', [ 'class' => 'chatbot-welcome' ], $this->msg( 'chatbot-welcome' )->text() );
		$html .= Html::closeElement( 'div' );
		
		// 输入区域
		$html .= Html::openElement( 'div', [ 'class' => 'chatbot-input-container' ] );
		$html .= Html::openElement( 'div', [ 'class' => 'chatbot-input-wrapper' ] );
		
		$html .= Html::textarea( 'chatbot-input', '', [
			'id' => 'chatbot-input',
			'class' => 'chatbot-input',
			'placeholder' => $this->msg( 'chatbot-placeholder' )->text(),
			'rows' => 3
		] );
		
		$html .= Html::element( 'button', [
			'id' => 'chatbot-send',
			'class' => 'chatbot-send-btn'
		], $this->msg( 'chatbot-send' )->text() );
		
		$html .= Html::closeElement( 'div' );
		
		// 流式模式切换区域
		$html .= Html::openElement( 'div', [ 'class' => 'chatbot-controls' ] );
		
		// 流式显示开关
		$html .= Html::openElement( 'div', [ 'class' => 'chatbot-stream-control' ] );
		$html .= Html::rawElement( 'label', [ 'for' => 'chatbot-stream-toggle' ], 
			Html::element( 'input', [
				'type' => 'checkbox',
				'id' => 'chatbot-stream-toggle',
				'checked' => true
			] ) . ' 流式显示' );
		$html .= Html::closeElement( 'div' );
		
		// Tools 功能开关
		$html .= Html::openElement( 'div', [ 'class' => 'chatbot-tools-control' ] );
		$html .= Html::rawElement( 'label', [ 'for' => 'chatbot-tools-toggle' ], 
			Html::element( 'input', [
				'type' => 'checkbox',
				'id' => 'chatbot-tools-toggle',
				'checked' => true
			] ) . ' 🛠️ 启用 Tools' );
		
		// 工具下拉框（由 JavaScript 动态填充）
		$html .= Html::rawElement( 'select', [
			'id' => 'chatbot-tools-select',
			'class' => 'chatbot-tools-select',
			'disabled' => true
		], Html::element( 'option', [ 'value' => '' ], '加载中...' ) );
		
		$html .= Html::closeElement( 'div' );
		
		// AI提供商选择区域
		$html .= Html::openElement( 'div', [ 'class' => 'chatbot-provider-control' ] );
		$html .= Html::rawElement( 'label', [ 'for' => 'chatbot-provider-select' ], 'AI提供商: ' );
		$html .= Html::rawElement( 'select', [
			'id' => 'chatbot-provider-select',
			'class' => 'chatbot-provider-select'
		], 
			Html::element( 'option', [ 'value' => 'deepseek' ], 'DeepSeek' ) .
			Html::element( 'option', [ 'value' => 'zhipuai' ], 'ZhipuAI' )
		);
		$html .= Html::closeElement( 'div' );
		
		// AI模型选择区域
		$html .= Html::openElement( 'div', [ 'class' => 'chatbot-model-control' ] );
		$html .= Html::rawElement( 'label', [ 'for' => 'chatbot-model-select' ], 'AI模型: ' );
		$html .= Html::rawElement( 'select', [
			'id' => 'chatbot-model-select',
			'class' => 'chatbot-model-select'
		], 
			Html::element( 'option', [ 'value' => 'deepseek-chat' ], 'deepseek-chat' ) .
			Html::element( 'option', [ 'value' => 'deepseek-reasoner' ], 'deepseek-reasoner' )
		);
		$html .= Html::closeElement( 'div' );
		
		$html .= Html::closeElement( 'div' );
		
		// 状态区域
		$html .= Html::openElement( 'div', [ 'id' => 'chatbot-status', 'class' => 'chatbot-status' ] );
		$html .= Html::element( 'span', [ 'class' => 'chatbot-status-text' ], $this->msg( 'chatbot-ready' )->text() );
		$html .= Html::closeElement( 'div' );
		
		$html .= Html::closeElement( 'div' );
		$html .= Html::closeElement( 'div' );
		$html .= Html::closeElement( 'div' );
		
		// 查看日志链接（移到最下面）
		$html .= Html::openElement( 'div', [ 'class' => 'chatbot-logs-link' ] );
		$html .= Html::element( 'a', [
			'href' => '#',
			'id' => 'chatbot-view-logs',
			'class' => 'chatbot-logs-btn'
		], '查看聊天日志' );
		$html .= Html::closeElement( 'div' );
		
		$output->addHTML( $html );
	}
	
	/**
	 * 获取组名
	 */
	protected function getGroupName() {
		return 'other';
	}
}
