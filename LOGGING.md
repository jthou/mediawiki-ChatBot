# ChatBot 统一日志系统

## 概述

ChatBot 扩展实现了一个统一的日志系统，支持前端（浏览器 Console）和后端（日志文件）的日志记录。

## 日志级别

日志系统支持 4 个级别（从低到高）：

1. **DEBUG** - 调试信息，详细的执行流程
2. **INFO** - 一般信息，正常的操作记录
3. **WARN** - 警告信息，潜在问题
4. **ERROR** - 错误信息，需要关注的问题

## 前端日志

### 使用方式

前端日志通过 `ChatBotLogger.js` 提供，会在浏览器 Console 中输出。

```javascript
// 在页面中引入
mw.loader.load( 'ext.chatbot.logger' );

// 使用
ChatBotLogger.info( 'User clicked send button' );
ChatBotLogger.error( 'API call failed', { status: 500, message: 'Server error' } );
ChatBotLogger.debug( 'Loading tools', { count: 7 } );
```

### 输出格式

```
2025-10-26 15:30:45.123 [INFO] [sendMessage] [ChatBot] API Request: chatbot
  Data: {
    "action": "chatbot",
    "action_type": "chat",
    "message": "Hello"
  }
```

### 配置

```javascript
// 设置日志级别
ChatBotLogger.setLevel( 'DEBUG' );

// 启用/禁用日志
ChatBotLogger.setEnabled( true );

// 记录 API 调用
ChatBotLogger.api( 'chat', { message: 'hello' }, response );

// 记录 Tool 调用
ChatBotLogger.tool( 'search_pages', { search: 'test' }, result );
```

## 后端日志

### 使用方式

后端日志通过 `ChatBotLogger.php` 提供，会写入日志文件。

```php
$logger = \MediaWiki\Extension\ChatBot\ChatBotLogger::getInstance();

$logger->info( 'ChatBot API called' );
$logger->error( 'API call failed', [ 'status' => 500 ] );
$logger->debug( 'Loading tools', [ 'count' => 7 ] );
```

### 日志文件位置

日志文件位于：`logs/[ChatBot]_debug.log`

日志会同时写入：
1. 日志文件：`logs/[ChatBot]_debug.log`
2. MediaWiki 调试日志（如果启用）：`debug.log`

### 输出格式

```
2025-10-26 15:30:45.123 [INFO] ChatBot API Request: chatbot | Context: {"action":"chatbot"} | Data: {"message":"Hello"}
```

### 配置

在 `LocalSettings.php` 中配置：

```php
// 启用 ChatBot 日志
$wgChatBotEnableDebugLog = true;

// 设置日志级别（DEBUG, INFO, WARN, ERROR）
$wgChatBotDebugLevel = 'INFO';
```

## 统一的使用规范

### 1. 日志前缀

所有日志都以 `[ChatBot]` 开头，便于过滤和查找。

### 2. 时间戳格式

统一使用 `YYYY-MM-DD HH:mm:ss.SSS` 格式。

### 3. 日志级别选择

- **DEBUG**：详细的执行流程，开发时使用
- **INFO**：关键操作和状态变化
- **WARN**：潜在问题，不影响功能但需要关注
- **ERROR**：错误信息，需要立即处理

### 4. 数据记录

```javascript
// ✅ 好的做法
ChatBotLogger.info( 'API call', { 
  url: '/api/chatbot',
  params: { message: 'hello' }
});

// ❌ 不好的做法
ChatBotLogger.info( 'API call' ); // 缺少上下文
```

## 最佳实践

### 1. 记录关键操作

```javascript
// 发送消息
ChatBotLogger.info( 'User sending message', { 
  message: message.substring(0, 50) + '...',
  provider: this.provider,
  model: this.model
});

// API 调用
ChatBotLogger.api( 'chat', params, response );
```

### 2. 记录错误详情

```javascript
// ✅ 好的做法
ChatBotLogger.error( 'API call failed', {
  error: error.message,
  status: error.status,
  url: '/api/chatbot'
});

// ❌ 不好的做法
ChatBotLogger.error( 'API call failed' ); // 缺少错误详情
```

### 3. 使用合适的神色

```javascript
// 开发时用 DEBUG
ChatBotLogger.debug( 'Tool called', { tool: 'search_pages', args });

// 正常操作用 INFO
ChatBotLogger.info( 'Tool execution complete', result );

// 异常用 WARN
ChatBotLogger.warn( 'API timeout, retrying', { attempt: 2 });

// 错误用 ERROR
ChatBotLogger.error( 'Critical error', { error });
```

## 查看日志

### 前端日志（浏览器）

打开浏览器开发者工具（F12），查看 Console 标签页。

### 后端日志（服务器）

```bash
# 查看实时日志
tail -f /path/to/mediawiki/logs/[ChatBot]_debug.log

# 查看最近的日志
tail -100 /path/to/mediawiki/logs/[ChatBot]_debug.log

# 搜索特定错误
grep "ERROR" /path/to/mediawiki/logs/[ChatBot]_debug.log
```

## 日志示例

### 前端日志示例

```
2025-10-26 15:30:45.123 [INFO] [sendMessage] [ChatBot] User sending message
  Data: {
    "message": "搜索 Wikipedia 相关页面",
    "provider": "deepseek",
    "model": "deepseek-chat"
  }

2025-10-26 15:30:45.456 [INFO] [sendToBackend] [ChatBot] API Request: chatbot
  Data: {
    "action": "chatbot",
    "action_type": "chat",
    "message": "搜索 Wikipedia 相关页面"
  }

2025-10-26 15:30:46.789 [DEBUG] [loadTools] [ChatBot] Loading tools
  Data: {
    "tools": 7,
    "enabled": true
  }

2025-10-26 15:30:47.012 [ERROR] [sendToBackend] [ChatBot] API call failed
  Data: {
    "error": "Network error",
    "status": 500
  }
```

### 后端日志示例

```
2025-10-26 15:30:45.123 [INFO] ChatBot API Request: chatbot | Context: {"action":"chat","user":"Justin"} | Data: {"message":"搜索 Wikipedia 相关页面"}

2025-10-26 15:30:45.456 [INFO] LLM Call: deepseek/deepseek-chat | Data: {"provider":"deepseek","model":"deepseek-chat","prompt":"搜索 Wikipedia 相关页面..."}

2025-10-26 15:30:46.789 [INFO] Tool Call: search_pages | Data: {"tool":"search_pages","arguments":{"search":"Wikipedia","limit":10},"result":{"results":[...]}}

2025-10-26 15:30:47.012 [ERROR] API call failed | Context: {"provider":"deepseek"} | Data: {"error":"Connection timeout"}
```

## 故障排查

### 问题：前端日志不显示

1. 检查是否引入了 `ChatBotLogger.js`
2. 检查日志级别设置是否过滤了日志
3. 检查浏览器 Console 过滤器设置

### 问题：后端日志文件不存在

1. 检查 `logs` 目录是否存在
2. 检查文件权限（需要 755 或 777）
3. 检查配置 `$wgChatBotEnableDebugLog` 是否为 true

### 问题：日志级别不正确

1. 检查配置 `$wgChatBotDebugLevel`
2. 确保使用正确的日志方法（info/error 等）

## 配置示例

### LocalSettings.php

```php
// ChatBot 配置
wfLoadExtension( 'ChatBot' );

$wgChatBotProvider = 'deepseek';
$wgChatBotDeepSeekApiKey = 'your-api-key';
$wgChatBotModel = 'deepseek-chat';

// 日志配置
$wgChatBotEnableDebugLog = true;  // 启用日志
$wgChatBotDebugLevel = 'INFO';    // 日志级别
```

## 总结

统一的日志系统提供了：

1. **前端日志**：浏览器 Console 输出，便于开发调试
2. **后端日志**：日志文件记录，便于问题追踪
3. **统一格式**：时间戳 + 级别 + 消息 + 数据
4. **灵活配置**：可以设置日志级别和开关
5. **易于使用**：简洁的 API 调用

通过使用统一的日志系统，可以更好地调试和监控 ChatBot 的运行状态。
