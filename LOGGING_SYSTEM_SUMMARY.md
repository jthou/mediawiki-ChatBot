# ChatBot 统一日志系统总结

## 已创建的文件

### 1. 核心日志类

#### 后端日志系统
- **文件**：`includes/ChatBotLogger.php`
- **功能**：提供统一的日志记录功能
- **特点**：
  - 单例模式，全局唯一实例
  - 支持 4 个日志级别（DEBUG, INFO, WARN, ERROR）
  - 自动写入 `logs/[ChatBot]_debug.log`
  - 同时输出到 MediaWiki 调试日志

#### 前端日志系统
- **文件**：`resources/js/ChatBotLogger.js`
- **功能**：提供统一的浏览器 Console 日志
- **特点**：
  - 支持 4 个日志级别
  - 格式化时间戳
  - 获取调用堆栈
  - JSON 格式输出数据

### 2. 配置文件

#### 扩展配置
- **文件**：`extension.json`
- **更新**：
  - 添加 `ChatBotLogger` 到 `AutoloadClasses`
  - 添加日志配置项：
    - `ChatBotEnableDebugLog`：启用日志开关
    - `ChatBotDebugLevel`：日志级别设置

### 3. 文档

- `LOGGING.md`：日志系统详细说明
- `LOGGING_EXAMPLE.md`：使用示例和实践
- `LOGGING_SYSTEM_SUMMARY.md`：本文档（总结）

### 4. 集成状态

- ✅ 后端日志系统已创建
- ✅ 前端日志系统已创建
- ✅ 配置文件已更新
- ✅ 使用文档已创建
- ⚠️ 需要在实际代码中使用（待集成）

## 使用方法

### 后端使用

```php
// 获取日志实例
$logger = \MediaWiki\Extension\ChatBot\ChatBotLogger::getInstance();

// 记录日志
$logger->info( 'Message', [ 'key' => 'value' ] );
$logger->error( 'Error occurred', [ 'error' => $e->getMessage() ] );
$logger->api( 'chatbot', $params, $response );
$logger->tool( 'search_pages', $args, $result );
$logger->llm( 'deepseek', 'deepseek-chat', $prompt, $response );
```

### 前端使用

```javascript
// 使用全局实例
ChatBotLogger.info( 'Message', { key: 'value' } );
ChatBotLogger.error( 'Error occurred', { error: error.message } );
ChatBotLogger.api( 'chatbot', params, response );
ChatBotLogger.tool( 'search_pages', args, result );

// 配置
ChatBotLogger.setLevel( 'DEBUG' );
ChatBotLogger.setEnabled( true );
```

### 配置

在 `LocalSettings.php` 中：

```php
// 启用日志
$wgChatBotEnableDebugLog = true;

// 设置日志级别
$wgChatBotDebugLevel = 'INFO';  // DEBUG, INFO, WARN, ERROR
```

## 日志文件位置

- **后端日志**：`logs/[ChatBot]_debug.log`
- **MediaWiki 调试日志**：`debug.log`（如果配置了）
- **前端日志**：浏览器 Console

## 日志级别

从低到高：
1. **DEBUG** - 调试信息
2. **INFO** - 一般信息
3. **WARN** - 警告信息
4. **ERROR** - 错误信息

## 查看日志

### 前端日志

打开浏览器开发者工具（F12）→ Console 标签页

### 后端日志

```bash
# 实时查看
tail -f logs/[ChatBot]_debug.log

# 查看最近 100 行
tail -100 logs/[ChatBot]_debug.log

# 搜索特定内容
grep "ERROR" logs/[ChatBot]_debug.log
```

## 下一步

### 需要集成日志的代码

1. **ApiChatBot.php**
   - 替换现有的 `error_log()` 和 `wfDebugLog()`
   - 使用新的 `ChatBotLogger`

2. **chatbot.js**
   - 替换现有的 `console.log()` 调用
   - 使用新的 `ChatBotLogger`

3. **ApiChatBotTools.php**
   - 添加日志记录
   - 记录工具调用和结果

## 快速集成示例

### 后端集成

```php
// 在类的顶部
private $logger;

// 在构造函数或方法中
public function execute() {
    $this->logger = ChatBotLogger::getInstance();
    
    $this->logger->info( 'API called', [
        'action' => $action,
        'user' => $this->getUser()->getName()
    ] );
    
    // 替换现有的日志调用
    // error_log( 'message' ); → $this->logger->info( 'message' );
    // wfDebugLog( 'ChatBot', 'message' ); → $this->logger->info( 'message' );
}
```

### 前端集成

```javascript
// 在使用时引入（如果需要）
mw.loader.load( 'ext.chatbot.logger' );

// 替换现有的 console.log
// console.log( 'message', data ); → ChatBotLogger.info( 'message', data );

// 在所有关键位置添加日志
ChatBotLogger.info( 'User sending message', { message: message } );
ChatBotLogger.api( 'chatbot', params, response );
ChatBotLogger.error( 'API call failed', { error: error } );
```

## 优势

### 统一的日志系统提供了：

1. **一致性**：前后端使用相同的日志级别和格式
2. **可配置性**：可以设置日志级别和开关
3. **易于使用**：简洁的 API 调用
4. **便于调试**：统一的日志格式，便于查找和分析
5. **生产就绪**：支持日志级别过滤，可以控制输出量

## 总结

统一的日志系统已经建立完成，包括：

- ✅ 后端日志类（`ChatBotLogger.php`）
- ✅ 前端日志类（`ChatBotLogger.js`）
- ✅ 配置文件更新
- ✅ 详细的使用文档
- ✅ 完整的使用示例

现在需要在实际代码中集成使用。建议的集成顺序：

1. 先在后端 `ApiChatBot.php` 中使用
2. 然后在前端 `chatbot.js` 中使用
3. 测试日志输出是否正常
4. 根据实际需求调整日志级别
