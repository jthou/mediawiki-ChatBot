# ChatBot Tools 使用指南

## 概述

ChatBot Extension 现在支持将 MediaWiki API 转换为 LLM 可以调用的 tools。这让 AI 助手可以直接访问和操作 MediaWiki 的内容。

## API 端点

### 1. 获取可用 Tools 列表

```
GET /api.php?action=chatbot&action_type=tools
```

**响应示例**：

```json
{
  "tools": [
    {
      "type": "function",
      "function": {
        "name": "search_pages",
        "description": "在 MediaWiki 中搜索页面标题",
        "parameters": {
          ...
        }
      }
    },
    ...
  ]
}
```

### 2. 调用 Tool

```
POST /api.php?action=chatbot&action_type=call_tool
```

**请求参数**：

- `tool_name`: 工具名称（如 `search_pages`）
- `arguments`: 工具参数（JSON 格式）

**示例请求**：

```
POST /api.php?action=chatbot&action_type=call_tool
Content-Type: application/x-www-form-urlencoded

tool_name=search_pages&arguments={"search":"Wikipedia","limit":5}
```

**响应示例**：

```json
{
  "tool_result": {
    "results": [
      {
        "title": "Wikipedia:About",
        "snippet": "...",
        "size": 1234
      }
    ]
  }
}
```

## 可用的 Tools

### 1. search_pages - 搜索页面

在 MediaWiki 中搜索页面标题。

**参数**：
- `search` (string, 必需): 搜索关键词
- `limit` (number, 可选): 结果数量限制，默认 10

**示例**：

```javascript
// 前端调用
var api = new mw.Api();
api.post({
  action: 'chatbot',
  action_type: 'call_tool',
  tool_name: 'search_pages',
  arguments: JSON.stringify({
    search: 'Wikipedia',
    limit: 10
  })
}).done(function(data) {
  console.log('Results:', data.tool_result.results);
});
```

### 2. get_page_content - 获取页面原始内容

获取页面的 Wikitext 原始内容。

**参数**：
- `title` (string, 必需): 页面标题

**示例**：

```javascript
api.post({
  action: 'chatbot',
  action_type: 'call_tool',
  tool_name: 'get_page_content',
  arguments: JSON.stringify({
    title: 'Main Page'
  })
}).done(function(data) {
  console.log('Content:', data.tool_result.content);
});
```

### 3. get_page_rendered - 获取页面渲染后的 HTML

获取页面的渲染后的 HTML 内容。

**参数**：
- `title` (string, 必需): 页面标题

### 4. search_content - 在内容中搜索

搜索页面内容中的关键词。

**参数**：
- `search` (string, 必需): 搜索关键词
- `limit` (number, 可选): 结果数量限制，默认 10

### 5. get_recent_changes - 获取最近更改

获取最近的页面更改列表。

**参数**：
- `limit` (number, 可选): 结果数量限制，默认 50

### 6. get_categories - 获取页面的分类

获取指定页面的所有分类标签。

**参数**：
- `title` (string, 必需): 页面标题

### 7. get_user_info - 获取用户信息

获取当前登录用户的信息。

**参数**：无

## LLM 集成示例

### OpenAI GPT-4 集成

```javascript
// 1. 获取 tools 定义
var tools = [];
api.get({
  action: 'chatbot',
  action_type: 'tools'
}).done(function(data) {
  tools = data.tools;
  
  // 2. 发送消息给 LLM，包含 tools
  fetch('https://api.openai.com/v1/chat/completions', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': 'Bearer YOUR_API_KEY'
    },
    body: JSON.stringify({
      model: 'gpt-4',
      messages: [
        {
          role: 'user',
          content: '帮我搜索 "Wikipedia" 相关的页面'
        }
      ],
      tools: tools,
      tool_choice: 'auto'
    })
  }).then(function(response) {
    return response.json();
  }).then(function(data) {
    // 3. 检查 LLM 是否要调用工具
    if (data.choices[0].message.tool_calls) {
      var toolCall = data.choices[0].message.tool_calls[0];
      
      // 4. 执行工具调用
      api.post({
        action: 'chatbot',
        action_type: 'call_tool',
        tool_name: toolCall.function.name,
        arguments: JSON.stringify(JSON.parse(toolCall.function.arguments))
      }).done(function(toolResult) {
        console.log('Tool result:', toolResult);
        
        // 5. 将工具结果发送回 LLM
        // ...
      });
    }
  });
});
```

### DeepSeek API 集成

DeepSeek API 也支持 Function Calling，使用类似的方式：

```javascript
api.post({
  action: 'chatbot',
  action_type: 'chat',
  message: userMessage,
  provider: 'deepseek',
  model: 'deepseek-chat',
  stream: false,
  // 在消息中嵌入 tools 信息
  tools: tools
}).done(function(response) {
  // 处理响应
});
```

## 实际使用场景

### 场景 1: AI 助手搜索内容

用户：帮我搜索关于 "MediaWiki API" 的页面

AI 调用工具：
```javascript
{
  name: 'search_pages',
  arguments: {
    search: 'MediaWiki API',
    limit: 10
  }
}
```

### 场景 2: AI 助手读取页面内容

用户：给我看看 "Main Page" 的内容

AI 调用工具：
```javascript
{
  name: 'get_page_content',
  arguments: {
    title: 'Main Page'
  }
}
```

### 场景 3: AI 助手总结最近更改

用户：最近有哪些页面被修改了？

AI 调用工具：
```javascript
{
  name: 'get_recent_changes',
  arguments: {
    limit: 20
  }
}
```

## 注意事项

1. **权限检查**：某些工具可能需要特定的权限。确保用户在调用时具有相应权限。

2. **错误处理**：工具调用可能会失败，确保前端有适当的错误处理机制。

3. **性能考虑**：工具调用会增加响应时间，考虑在 LLM 中设置合适的 timeout。

4. **安全性**：不要将敏感的 API key 暴露在前端代码中。

## 扩展开发

### 添加新的 Tool

1. 在 `ApiChatBotTools.php` 的 `getToolsDefinition()` 中添加工具定义
2. 在 `executeTool()` 中添加工具执行逻辑
3. 更新 `TOOLS.md` 文档

### 示例：添加 "get_page_history" 工具

```php
// 1. 在 getToolsDefinition() 中添加
[
  'type' => 'function',
  'function' => [
    'name' => 'get_page_history',
    'description' => '获取页面的编辑历史',
    'parameters' => [
      'type' => 'object',
      'properties' => [
        'title' => [
          'type' => 'string',
          'description' => '页面标题'
        ]
      ],
      'required' => ['title']
    ]
  ]
]

// 2. 在 executeTool() 中添加 case
case 'get_page_history':
  return self::getPageHistory($api, $arguments);

// 3. 实现方法
private static function getPageHistory($api, $arguments) {
  // 实现逻辑
}
```

## 故障排查

### 工具调用失败

检查：
1. 工具名称是否正确
2. 参数格式是否正确（JSON 格式）
3. 用户是否有相应权限
4. MediaWiki API 是否正常工作

### Tools 定义为空

确保：
1. `ApiChatBotTools.php` 已正确加载
2. `extension.json` 中的类注册正确
3. 清除 MediaWiki 缓存

## 参考资料

- [MediaWiki API 文档](https://www.mediawiki.org/wiki/API)
- [OpenAI Function Calling](https://platform.openai.com/docs/guides/function-calling)
- [DeepSeek API 文档](https://platform.deepseek.com/api-docs)
