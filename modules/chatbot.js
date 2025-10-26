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
		this.streamMode = true; // 默认启用流式模式
		this.provider = 'deepseek'; // 默认提供商
		this.model = 'deepseek-chat'; // 默认模型
		this.tools = []; // 可用的 tools 列表
		this.toolCallsEnabled = true; // 是否启用 tool calls（默认启用）
		
		this.init();
	}

	ChatBot.prototype = {
		
		/**
		 * 初始化ChatBot
		 */
		init: function () {
			this.bindEvents();
			this.checkStatus();
			this.setDefaultProvider();
			this.updateModelOptions();
			this.loadTools(); // 加载 tools 定义
		},
		
		/**
		 * 设置默认提供商
		 */
		setDefaultProvider: function () {
			$( '#chatbot-provider-select' ).val( this.provider );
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
			
			// 流式模式切换
			$( '#chatbot-stream-toggle' ).on( 'change', function () {
				self.streamMode = $( this ).is( ':checked' );
			});
			
			// Tools 功能开关
			var toolsToggle = $( '#chatbot-tools-toggle' );
			var toolsSelect = $( '#chatbot-tools-select' );
			
			if ( toolsToggle.length > 0 ) {
				toolsToggle.on( 'change', function () {
					self.toolCallsEnabled = $( this ).is( ':checked' );
					console.log( 'Tools enabled:', self.toolCallsEnabled );
					
					// 启用或禁用 tools 下拉框
					toolsSelect.prop( 'disabled', !self.toolCallsEnabled );
				});
				
				// 设置初始状态
				self.toolCallsEnabled = toolsToggle.is( ':checked' );
				toolsSelect.prop( 'disabled', !self.toolCallsEnabled );
			}
			
			// AI提供商切换
			$( '#chatbot-provider-select' ).on( 'change', function () {
				self.provider = $( this ).val();
				self.updateModelOptions();
			});
			
			// AI模型切换
			$( '#chatbot-model-select' ).on( 'change', function () {
				self.model = $( this ).val();
			});
			
			// 查看日志
			$( '#chatbot-view-logs' ).on( 'click', function ( e ) {
				e.preventDefault();
				self.loadChatLogs();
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
			
			// 准备请求数据
			var toolsJson = this.toolCallsEnabled && this.tools.length > 0 
				? JSON.stringify( this.tools ) 
				: '[]';
			
			// 检查 tools JSON 序列化
			try {
				var parsedTools = JSON.parse( toolsJson );
				console.log( '[ChatBot] Tools JSON serialization check - valid, count:', parsedTools.length );
			} catch ( e ) {
				console.error( '[ChatBot] ERROR: Tools JSON serialization failed:', e, 'tools data:', this.tools );
				toolsJson = '[]'; // 确保发送空数组
			}
			
			var requestData = {
				action: 'chatbot',
				action_type: 'chat',
				message: message,
				stream: this.streamMode,
				provider: this.provider,
				model: this.model,
				tool_calls_enabled: this.toolCallsEnabled,
				tools: toolsJson
			};
			
			console.log( '[ChatBot] Sending request:', {
				action: 'chat',
				message_length: message.length,
				message_preview: message.substring( 0, 50 ) + ( message.length > 50 ? '...' : '' ),
				stream: requestData.stream,
				provider: requestData.provider,
				model: requestData.model,
				tool_calls_enabled: requestData.tool_calls_enabled,
				tools_json_length: toolsJson.length,
				tools_json_preview: toolsJson.substring( 0, 200 ) + ( toolsJson.length > 200 ? '...' : '' )
			} );
			
			if ( this.streamMode ) {
				// 流式模式：添加AI消息占位符
				var botMessageId = 'bot-' + Date.now();
				var botMessageHtml = $( '<div class="chatbot-message chatbot-message-bot" id="' + botMessageId + '">' )
					.append( $( '<div class="chatbot-message-content">' ).text( '' ) )
					.append( $( '<div class="chatbot-message-time">' ).text( new Date().toLocaleTimeString() ) );
				
				$( '#chatbot-messages' ).append( botMessageHtml );
				this.scrollToBottom();
				
				var api = new mw.Api();
				
				console.log( '[ChatBot] Sending API request (stream mode)' );
				
				api.post( requestData ).done( function ( data ) {
					console.log( '[ChatBot] API response received (stream mode):', data );
					
					if ( data.chatbot ) {
						console.log( '[ChatBot] chatbot object exists' );
						
						if ( data.chatbot.response ) {
							console.log( '[ChatBot] response field exists, length:', data.chatbot.response.length );
							// 流式显示响应
							self.streamResponse( botMessageId, data.chatbot.response );
							self.setStatus( mw.msg( 'chatbot-ready' ) );
						} else {
							console.error( '[ChatBot] ERROR: chatbot.response missing, available fields:', Object.keys( data.chatbot ) );
							console.error( '[ChatBot] Full response data:', JSON.stringify( data, null, 2 ) );
							self.setStatus( mw.msg( 'chatbot-error' ) );
						}
					} else {
						console.error( '[ChatBot] ERROR: chatbot object missing, top-level keys:', Object.keys( data ) );
						self.setStatus( mw.msg( 'chatbot-error' ) );
					}
				} ).fail( function ( error ) {
					console.error( 'ChatBot API error:', error );
					console.error( 'Error details:', JSON.stringify( error ) );
					var errorMsg = 'API错误: ';
					if ( error.error ) {
						errorMsg += error.error;
					} else if ( error.statusText ) {
						errorMsg += error.statusText;
					} else if ( error.status ) {
						errorMsg += 'HTTP ' + error.status;
					} else {
						errorMsg += '网络超时或连接失败';
					}
					$( '#' + botMessageId + ' .chatbot-message-content' ).text( errorMsg );
					self.setStatus( mw.msg( 'chatbot-error' ) );
				} );
			} else {
				// 非流式模式：传统方式
				var api = new mw.Api();
				
				console.log( '[ChatBot] Sending API request (non-stream mode)' );
				
				api.post( requestData ).done( function ( data ) {
					console.log( '[ChatBot] API response received (non-stream mode):', data );
					
					if ( data.chatbot ) {
						console.log( '[ChatBot] chatbot object exists' );
						
						if ( data.chatbot.response ) {
							console.log( '[ChatBot] response field exists, length:', data.chatbot.response.length );
							self.addMessage( 'bot', data.chatbot.response );
							self.setStatus( mw.msg( 'chatbot-ready' ) );
						} else {
							console.error( '[ChatBot] ERROR: chatbot.response missing, available fields:', Object.keys( data.chatbot ) );
							console.error( '[ChatBot] Full response data:', JSON.stringify( data, null, 2 ) );
							self.setStatus( mw.msg( 'chatbot-error' ) );
						}
					} else {
						console.error( '[ChatBot] ERROR: chatbot object missing, top-level keys:', Object.keys( data ) );
						self.setStatus( mw.msg( 'chatbot-error' ) );
					}
				} ).fail( function ( error ) {
					console.error( 'ChatBot API error:', error );
					console.error( 'Error details:', JSON.stringify( error ) );
					var errorMsg = 'API错误: ';
					if ( error.error ) {
						errorMsg += error.error;
					} else if ( error.statusText ) {
						errorMsg += error.statusText;
					} else if ( error.status ) {
						errorMsg += 'HTTP ' + error.status;
					} else {
						errorMsg += '网络超时或连接失败';
					}
					self.addMessage( 'bot', errorMsg );
					self.setStatus( mw.msg( 'chatbot-error' ) );
				} );
			}
		},
		
		/**
		 * 转义 HTML 但保留格式
		 */
		escapeHtml: function ( text ) {
			// 先转义 HTML 特殊字符
			var div = document.createElement( 'div' );
			div.textContent = text;
			var escaped = div.innerHTML;
			
			// 保留换行符 - 将 \n 转换为 <br>
			escaped = escaped.replace( /\n/g, '<br>' );
			
			return escaped;
		},
		
		/**
		 * 流式显示响应
		 */
		streamResponse: function ( messageId, response ) {
			var self = this;
			var content = $( '#' + messageId + ' .chatbot-message-content' );
			var text = '';
			var index = 0;
			
			function typeText() {
				if ( index < response.length ) {
					text += response.charAt( index );
					// 使用 html() 而不是 text()，以便显示换行符
					content.html( self.escapeHtml( text ) );
					self.scrollToBottom();
					index++;
					setTimeout( typeText, 30 ); // 30ms延迟，模拟打字效果
				} else {
					// 打字完成，移除光标效果
					$( '#' + messageId ).addClass( 'completed' );
				}
			}
			
			typeText();
		},
		
		/**
		 * 滚动到底部
		 */
		scrollToBottom: function () {
			var messagesContainer = $( '#chatbot-messages' );
			messagesContainer.scrollTop( messagesContainer[0].scrollHeight );
		},

		/**
		 * 添加消息到界面
		 */
		addMessage: function ( type, content ) {
			// 转义 HTML 并保留换行格式
			var escapedContent = this.escapeHtml( content );
			
			var messageHtml = $( '<div class="chatbot-message chatbot-message-' + type + '">' )
				.append( $( '<div class="chatbot-message-content">' ).html( escapedContent ) )
				.append( $( '<div class="chatbot-message-time">' ).text( new Date().toLocaleTimeString() ) );
			
			$( '#chatbot-messages' ).append( messageHtml );
			this.scrollToBottom();
		},

		/**
		 * 设置状态
		 */
		setStatus: function ( status ) {
			$( '.chatbot-status-text' ).text( status );
		},

		/**
		 * 更新模型选项
		 */
		updateModelOptions: function () {
			var modelSelect = $( '#chatbot-model-select' );
			var options = '';
			
			if ( this.provider === 'deepseek' ) {
				options = '<option value="deepseek-chat">deepseek-chat</option>' +
						  '<option value="deepseek-reasoner">deepseek-reasoner</option>';
			} else if ( this.provider === 'zhipuai' ) {
				options = '<option value="glm-4.6">glm-4.6 (对话)</option>';
			}
			
			modelSelect.html( options );
			this.model = modelSelect.val();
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
		},
		
		/**
		 * 加载聊天日志
		 */
		loadChatLogs: function () {
			var self = this;
			var api = new mw.Api();
			
			api.get( {
				action: 'chatbot',
				action_type: 'logs',
				limit: 20
			} ).done( function ( data ) {
				if ( data.logs ) {
					self.displayChatLogs( data.logs );
				}
			} ).fail( function ( error ) {
				console.error( 'Failed to load chat logs:', error );
			} );
		},
		
		/**
		 * 显示聊天日志
		 */
		displayChatLogs: function ( logs ) {
			var container = $( '#chatbot-logs-container' );
			
			if ( container.length === 0 ) {
				// 创建日志容器
				container = $( '<div id="chatbot-logs-container" class="chatbot-logs-container"></div>' );
				$( '#chatbot-container' ).append( container );
			}
			
			var html = '<h3>聊天日志 (最近20条)</h3>';
			
			logs.forEach( function ( log ) {
				var entryClass = 'chatbot-log-entry';
				if ( log.action === 'request' ) {
					entryClass += ' request';
				} else if ( log.action === 'response' ) {
					entryClass += ' response';
				}
				if ( log.error ) {
					entryClass += ' error';
				}
				
				html += '<div class="' + entryClass + '">';
				html += '<div class="chatbot-log-header">';
				html += log.timestamp + ' - ' + log.user + ' - ' + log.action;
				if ( log.provider && log.model ) {
					html += ' (' + log.provider + '/' + log.model + ')';
				}
				html += '</div>';
				html += '<div class="chatbot-log-content">';
				html += log.message || log.response || '';
				html += '</div>';
				html += '</div>';
			} );
			
			container.html( html );
			container.show();
		},
		
		/**
		 * 加载可用的 tools
		 */
		loadTools: function () {
			var self = this;
			var api = new mw.Api();
			
			// 无论是否启用都加载 tools 定义，但不影响基本功能
			api.get( {
				action: 'chatbot',
				action_type: 'tools'
			} ).done( function ( data ) {
				if ( data.tools ) {
					self.tools = data.tools;
					console.log( 'Loaded', self.tools.length, 'tools (enabled:', self.toolCallsEnabled, ')' );
					// 显示 tools 列表
					self.displayToolsList();
				}
			} ).fail( function ( error ) {
				console.warn( 'Tools not available (this is OK):', error );
				// 不显示错误给用户，避免影响正常使用
			} );
		},
		
		/**
		 * 显示 tools 列表（填充下拉框）
		 */
		displayToolsList: function () {
			if ( !this.tools || this.tools.length === 0 ) {
				return;
			}
			
			var toolsSelect = $( '#chatbot-tools-select' );
			
			if ( toolsSelect.length === 0 ) {
				return;
			}
			
			// 清空下拉框
			toolsSelect.empty();
			
			// 添加默认选项
			toolsSelect.append( '<option value="">选择工具查看详情（' + this.tools.length + ' 个可用）</option>' );
			
			// 添加工具选项
			var self = this;
			this.tools.forEach( function ( tool ) {
				var toolInfo = tool.function || tool;
				var name = toolInfo.name || 'Unknown';
				var desc = toolInfo.description || 'No description';
				
				// 截断描述
				var shortDesc = desc.length > 40 ? desc.substring( 0, 40 ) + '...' : desc;
				
				toolsSelect.append( '<option value="' + mw.html.escape( name ) + '" title="' + mw.html.escape( desc ) + '">' + mw.html.escape( name ) + ' - ' + mw.html.escape( shortDesc ) + '</option>' );
			} );
			
			// 启用下拉框
			toolsSelect.prop( 'disabled', !this.toolCallsEnabled );
			
			// 添加选中事件，显示完整描述
			toolsSelect.off( 'change.toolDetail' ).on( 'change.toolDetail', function () {
				var selectedTool = $( this ).find( ':selected' );
				if ( selectedTool.val() ) {
					var fullDesc = selectedTool.attr( 'title' );
					if ( fullDesc ) {
						// 可以在这里显示提示或其他操作
						console.log( 'Selected tool:', selectedTool.val() );
						console.log( 'Description:', fullDesc );
					}
				}
			} );
		},
		
		/**
		 * 调用工具
		 */
		callTool: function ( toolName, args ) {
			var self = this;
			var api = new mw.Api();
			
			return api.post( {
				action: 'chatbot',
				action_type: 'call_tool',
				tool_name: toolName,
				arguments: JSON.stringify( args )
			} ).then( function ( data ) {
				if ( data.tool_result ) {
					return data.tool_result;
				} else {
					throw new Error( 'Invalid tool result' );
				}
			}, function ( error ) {
				console.error( 'Tool call failed:', error );
				return { error: error.error || 'Tool call failed' };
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
