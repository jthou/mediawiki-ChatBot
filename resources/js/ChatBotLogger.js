/**
 * ChatBot 统一日志系统
 * 
 * @file
 * @ingroup Extensions
 */

( function () {
	'use strict';

	/**
	 * ChatBot Logger - 统一的日志记录工具
	 */
	function ChatBotLogger() {
		this.enabled = true; // 是否启用日志
		this.level = 'INFO'; // 默认日志级别
		this.prefix = '[ChatBot]'; // 日志前缀
	}

	ChatBotLogger.prototype = {

		/**
		 * 格式化时间戳
		 */
		formatTimestamp: function() {
			var now = new Date();
			var year = now.getFullYear();
			var month = String( now.getMonth() + 1 ).padStart( 2, '0' );
			var day = String( now.getDate() ).padStart( 2, '0' );
			var hours = String( now.getHours() ).padStart( 2, '0' );
			var minutes = String( now.getMinutes() ).padStart( 2, '0' );
			var seconds = String( now.getSeconds() ).padStart( 2, '0' );
			var ms = String( now.getMilliseconds() ).padStart( 3, '0' );
			return year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' + seconds + '.' + ms;
		},

		/**
		 * 获取调用堆栈（简化版）
		 */
		getCaller: function() {
			try {
				throw new Error();
			} catch ( e ) {
				var stack = e.stack.split( '\n' );
				// 跳过 Error 和当前函数，取调用者
				if ( stack.length > 2 ) {
					var caller = stack[ 2 ].trim();
					// 提取函数名
					var match = caller.match( /at\s+(.+?)\s*\(/ );
					if ( match ) {
						return match[ 1 ];
					}
				}
				return 'unknown';
			}
		},

		/**
		 * 格式化日志消息
		 */
		formatMessage: function( level, message, data ) {
			var timestamp = this.formatTimestamp();
			var caller = this.getCaller();
			var logMessage = timestamp + ' [' + level + '] [' + caller + '] ' + this.prefix + ' ' + message;
			
			if ( data !== undefined ) {
				return logMessage + '\n  Data: ' + JSON.stringify( data, null, 2 );
			}
			
			return logMessage;
		},

		/**
		 * 输出日志到 console
		 */
		output: function( level, message, data ) {
			if ( !this.enabled ) {
				return;
			}

			var formatted = this.formatMessage( level, message, data );
			var parts = formatted.split( '\n' );

			// 根据级别选择不同的 console 方法
			switch ( level ) {
				case 'ERROR':
					console.error( parts[ 0 ] );
					if ( parts.length > 1 ) {
						console.error( parts.slice( 1 ).join( '\n' ) );
					}
					if ( data !== undefined ) {
						console.error( data );
					}
					break;
				
				case 'WARN':
					console.warn( parts[ 0 ] );
					if ( parts.length > 1 ) {
						console.warn( parts.slice( 1 ).join( '\n' ) );
					}
					if ( data !== undefined ) {
						console.warn( data );
					}
					break;
				
				case 'DEBUG':
					console.debug( parts[ 0 ] );
					if ( parts.length > 1 ) {
						console.debug( parts.slice( 1 ).join( '\n' ) );
					}
					if ( data !== undefined ) {
						console.debug( data );
					}
					break;
				
				default: // INFO
					console.log( parts[ 0 ] );
					if ( parts.length > 1 ) {
						console.log( parts.slice( 1 ).join( '\n' ) );
					}
					if ( data !== undefined ) {
						console.log( data );
					}
			}
		},

		/**
		 * 记录 ERROR 级别日志
		 */
		error: function( message, data ) {
			this.output( 'ERROR', message, data );
		},

		/**
		 * 记录 WARN 级别日志
		 */
		warn: function( message, data ) {
			this.output( 'WARN', message, data );
		},

		/**
		 * 记录 INFO 级别日志
		 */
		info: function( message, data ) {
			this.output( 'INFO', message, data );
		},

		/**
		 * 记录 DEBUG 级别日志
		 */
		debug: function( message, data ) {
			if ( this.level === 'DEBUG' ) {
				this.output( 'DEBUG', message, data );
			}
		},

		/**
		 * 记录 API 请求日志
		 */
		api: function( action, params, response ) {
			this.info( 'API Request: ' + action, {
				action: action,
				params: params,
				response: response
			} );
		},

		/**
		 * 记录 Tool 调用日志
		 */
		tool: function( toolName, args, result ) {
			this.info( 'Tool Call: ' + toolName, {
				tool: toolName,
				arguments: args,
				result: result
			} );
		},

		/**
		 * 设置日志级别
		 */
		setLevel: function( level ) {
			this.level = level;
		},

		/**
		 * 启用/禁用日志
		 */
		setEnabled: function( enabled ) {
			this.enabled = enabled;
		}
	};

	// 创建全局实例
	window.ChatBotLogger = new ChatBotLogger();

	// 也可以作为模块导出
	if ( typeof module !== 'undefined' && module.exports ) {
		module.exports = ChatBotLogger;
	}

}() );



