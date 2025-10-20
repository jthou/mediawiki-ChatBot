/**
 * ChatBot Frontend JavaScript Module
 * 
 * @file
 * @ingroup Extensions
 */

( function () {
	'use strict';

	// ChatBot 主类
	function ChatBot() {
		this.config = mw.config.get( 'wgChatBotConfig' ) || {};
		this.messages = [];
		this.currentMessage = '';
		
		this.init();
	}

	ChatBot.prototype = {
		
		/**
		 * 初始化ChatBot
		 */
		init: function () {
			this.bindEvents();
			this.checkStatus();
		},

		/**
		 * 绑定事件
		 */
		bindEvents: function () {
			var self = this;

			// 发送按钮点击事件
			$( '#chatbot-send' ).on( 'click', function () {
				self.sendMessage();
			});

			// 输入框回车事件
			$( '#chatbot-input' ).on( 'keydown', function ( e ) {
				if ( e.key === 'Enter' && !e.shiftKey ) {
					e.preventDefault();
					self.sendMessage();
				}
			});

			// 输入框内容变化
			$( '#chatbot-input' ).on( 'input', function () {
				self.currentMessage = $( this ).val();
			});
		},

		/**
		 * 发送消息
		 */
		sendMessage: function () {
			var message = $( '#chatbot-input' ).val().trim();
			
			if ( !message ) {
				return;
			}

			// 添加用户消息到界面
			this.addMessage( 'user', message );
			
			// 清空输入框
			$( '#chatbot-input' ).val( '' );
			this.currentMessage = '';
			
			// 显示发送状态
			this.setStatus( mw.msg( 'chatbot-sending' ) );
			
			// 发送到后端
			this.sendToBackend( message );
		},

		/**
		 * 发送到后端
		 */
		sendToBackend: function ( message ) {
			var self = this;
			
			var api = new mw.Api();
			api.post( {
				action: 'chatbot',
				action_type: 'chat',
				message: message
			} ).done( function ( data ) {
				if ( data.chatbot && data.chatbot.response ) {
					self.addMessage( 'bot', data.chatbot.response );
					self.setStatus( mw.msg( 'chatbot-ready' ) );
				} else {
					self.setStatus( mw.msg( 'chatbot-error' ) );
				}
			} ).fail( function ( error ) {
				console.error( 'ChatBot API error:', error );
				self.addMessage( 'bot', mw.msg( 'chatbot-error' ) );
				self.setStatus( mw.msg( 'chatbot-error' ) );
			} );
		},

		/**
		 * 添加消息到界面
		 */
		addMessage: function ( type, content ) {
			var messageHtml = $( '<div class="chatbot-message chatbot-message-' + type + '">' )
				.append( $( '<div class="chatbot-message-content">' ).text( content ) )
				.append( $( '<div class="chatbot-message-time">' ).text( new Date().toLocaleTimeString() ) );
			
			$( '#chatbot-messages' ).append( messageHtml );
			
			// 滚动到底部
			var messagesContainer = $( '#chatbot-messages' );
			messagesContainer.scrollTop( messagesContainer[0].scrollHeight );
		},

		/**
		 * 设置状态
		 */
		setStatus: function ( status ) {
			$( '.chatbot-status-text' ).text( status );
		},

		/**
		 * 检查状态
		 */
		checkStatus: function () {
			var self = this;
			
			var api = new mw.Api();
			api.get( {
				action: 'chatbot',
				action_type: 'status'
			} ).done( function ( data ) {
				if ( data.status && data.status.status === 'running' ) {
					self.setStatus( mw.msg( 'chatbot-ready' ) );
				} else {
					self.setStatus( mw.msg( 'chatbot-error' ) );
				}
			} ).fail( function () {
				self.setStatus( mw.msg( 'chatbot-error' ) );
			} );
		}
	};

	// 页面加载完成后初始化
	mw.hook( 'wikipage.content' ).add( function () {
		if ( $( '#chatbot-container' ).length > 0 ) {
			new ChatBot();
		}
	} );

}() );
