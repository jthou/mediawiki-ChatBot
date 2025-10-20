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
			'api_key' => $config->get( 'ChatBotApiKey' ),
			'model' => $config->get( 'ChatBotModel' ),
			'max_tokens' => $config->get( 'ChatBotMaxTokens' ),
			'temperature' => $config->get( 'ChatBotTemperature' )
		];
		
		// 添加配置变量
		$output->addJsConfigVars( [
			'wgChatBotConfig' => $chatbotConfig
		] );
		
		// 检查API Key
		if ( empty( $chatbotConfig['api_key'] ) ) {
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
		
		// 状态区域
		$html .= Html::openElement( 'div', [ 'id' => 'chatbot-status', 'class' => 'chatbot-status' ] );
		$html .= Html::element( 'span', [ 'class' => 'chatbot-status-text' ], $this->msg( 'chatbot-ready' )->text() );
		$html .= Html::closeElement( 'div' );
		
		$html .= Html::closeElement( 'div' );
		$html .= Html::closeElement( 'div' );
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
