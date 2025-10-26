# ChatBot 日志系统使用示例

## 快速开始

### 1. 配置日志

在 `LocalSettings.php` 中添加：

```php
// 启用日志
$wgChatBotEnableDebugLog = true;

// 设置日志级别
$wgChatBotDebugLevel = 'INFO';  // 可选: DEBUG, INFO, WARN, ERROR
```

### 2. 后端使用

```php
// 在任何 PHP 文件中
$logger = \MediaWiki\Extension\ChatBot\ChatBotLogger::getInstance();

// 记录一般信息
$logger->info( 'User logged in', [ 'user' => 'Justin' ] );

// 记录错误
$logger->error( 'API call failed', [ 'status' => 500 ] );

// 记录 API 调用
$logger->api( 'chatbot', [ 'message' => 'hello' ], $response );

// 记录 Tool 调用
$logger->tool( 'search_pages', [ 'search' => 'test' ], $result );

// 记录 LLM 调用
$logger->llm( 'deepseek', 'deepseek-chat', $prompt, $response );
```

### 3. 前端使用

```javascript
// 在 JavaScript 文件中
// 引入（如果需要单独加载）
mw.loader.load( 'ext.chatbot.logger' );

// 记录一般信息
ChatBotLogger.info( 'User clicked send' );

// 记录错误
ChatBotLogger.error( 'API call failed', { status: 500 } );

// 记录 API 调用
ChatBotLogger.api( 'chat', { message: 'hello' }, response );

// 记录 Tool 调用
ChatBotLogger.tool( 'search_pages', { search: 'test' }, result );
```

## 实际使用场景

### 场景 1: 记录 API 调用

```php
// ApiChatBot.php
public function execute() {
    $this->logger->info( 'API called', [
        'action' => $action,
        'user' => $this->getUser()->getName()
    ] );
    
    // 处理逻辑...
    
    $this->logger->info( 'API completed', [
        'action' => $action,
        'success' => true
    ] );
}
```

### 场景 2: 记录错误

```php
try {
    $response = $this->callDeepSeekAPI( $message, $apiKey );
} catch ( Exception $e ) {
    $this->logger->error( 'API call failed', [
        'provider' => 'deepseek',
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ] );
    
    return [ 'error' => true, 'message' => $e->getMessage() ];
}
```

### 场景 3: 记录 LLM 调用

```php
$prompt = "Please search for information about " . $keyword;

$this->logger->llm( 
    $provider,      // 'deepseek'
    $model,        // 'deepseek-chat'
    $prompt,       // 用户提示
    $response      // LLM 响应
);
```

### 场景 4: 记录 Tool 调用

```php
$result = ApiChatBotTools::executeTool( 'search_pages', [
    'search' => 'Wikipedia',
    'limit' => 10
] );

$this->logger->tool( 'search_pages', [
    'search' => 'Wikipedia',
    'limit' => 10
], $result );
```

## 查看日志

### 前端日志（浏览器）

```javascript
// 打开浏览器开发者工具（F12）
// 查看 Console 标签页

// 过滤 ChatBot 日志
// 在 Console 过滤框中输入: [ChatBot]
```

### 后端日志（服务器）

```bash
# 查看实时日志
tail -f logs/[ChatBot]_debug.log

# 查看最近的日志（100行）
tail -100 logs/[ChatBot]_debug.log

# 查看特定的日志级别
grep "ERROR" logs/[ChatBot]_debug.log
grep "INFO" logs/[ChatBot]_debug.log

# 搜索特定的用户或操作
grep "user.*Justin" logs/[ChatBot]_debug.log
grep "Tool Call" logs/[ChatBot]_debug.log
```

## 日志级别示例

### DEBUG 级别

```php
$this->logger->debug( 'Processing request', [
    'step' => 1,
    'data' => $params
] );
```

**输出**：详细的调试信息，仅在 `$wgChatBotDebugLevel = 'DEBUG'` 时显示

### INFO 级别

```php
$this->logger->info( 'User sent message', [
    'user' => 'Justin',
    'message' => substr( $message, 0, 50 )
] );
```

**输出**：关键操作和状态变化，默认显示

### WARN 级别

```php
$this->logger->warn( 'API timeout, retrying', [
    'attempt' => 2,
    'provider' => 'deepseek'
] );
```

**输出**：潜在问题，需要关注

### ERROR 级别

```php
$this->logger->error( 'Critical error occurred', [
    'error' => $e->getMessage(),
    'file' => $e->getFile(),
    'line' => $e->getLine()
] );
```

**输出**：错误信息，必须处理

## 日志文件位置

- 后端日志：`logs/[ChatBot]_debug.log`
- MediaWiki 调试日志：`debug.log`（如果配置了）

## 日志格式

### 前端日志格式

```
2025-10-26 15:30:45.123 [INFO] [sendMessage] [ChatBot] User sending message
  Data: {
    "message": "搜索 Wikipedia",
    "provider": "deepseek"
  }
```

### 后端日志格式

```
2025-10-26 15:30:45.123 [INFO] User sending message | Context: {"user":"Justin"} | Data: {"message":"搜索 Wikipedia","provider":"deepseek"}
```

## 配置选项

```php
// LocalSettings.php

// 启用日志
$wgChatBotEnableDebugLog = true;

// 日志级别（从低到高）：DEBUG < INFO < WARN < ERROR
// 只会显示该级别及以上的日志
$wgChatBotDebugLevel = 'INFO';

// 例如：设置为 'WARN' 时，只显示 WARN 和 ERROR 日志
// 设置为 'ERROR' 时，只显示 ERROR 日志
```

## 最佳实践

### 1. 不要在日志中记录敏感信息

```php
// ❌ 不好的做法
$this->logger->info( 'User API key', [ 'key' => $apiKey ] );

// ✅ 好的做法
$this->logger->info( 'API key configured', [ 'length' => strlen( $apiKey ) ] );
```

### 2. 使用合适的日志级别

```php
// 调试用 DEBUG
$this->logger->debug( 'Variable value', [ 'var' => $value ] );

// 正常操作用 INFO
$this->logger->info( 'Operation completed', [ 'result' => 'success' ] );

// 异常用 WARN
$this->logger->warn( 'Performance issue', [ 'time' => $elapsedTime ] );

// 错误用 ERROR
$this->logger->error( 'Operation failed', [ 'error' => $e->getMessage() ] );
```

### 3. 提供足够的上下文

```php
// ❌ 不好的做法
$this->logger->error( 'Failed' );

// ✅ 好的做法
$this->logger->error( 'API call failed', [
    'provider' => 'deepseek',
    'endpoint' => '/v1/chat/completions',
    'status' => $httpCode,
    'error' => $errorMessage
] );
```

## 故障排查

### 问题：日志文件不存在

**原因**：日志目录不存在或没有写权限

**解决**：
```bash
# 创建日志目录
mkdir -p /path/to/mediawiki/logs

# 设置权限
chmod 755 /path/to/mediawiki/logs
```

### 问题：日志太多

**原因**：日志级别设置太低

**解决**：
```php
// 提高日志级别，只显示重要信息
$wgChatBotDebugLevel = 'WARN';  // 或 'ERROR'
```

### 问题：前端日志不显示

**原因**：浏览器 Console 过滤器设置

**解决**：
1. 打开浏览器开发者工具（F12）
2. 检查 Console 过滤器设置
3. 确保 "Info" 级别未被过滤

## 总结

统一的日志系统提供了：

- ✅ 前端 Console 日志
- ✅ 后端文件日志
- ✅ 统一的日志格式
- ✅ 灵活的日志级别
- ✅ 易于配置和使用

通过使用统一的日志系统，可以更好地调试和监控 ChatBot 的运行状态。
