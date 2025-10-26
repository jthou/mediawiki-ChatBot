# ChatBot 前端 Tools 使用指南

## 概述

ChatBot 扩展现在支持 Tools 功能，让 AI 可以直接调用 MediaWiki API。本文档说明前端如何使用和配置 Tools。

## 功能概览

### 1. Tools 开关

在 ChatBot 界面上有一个 **"启用 Tools（AI 可调用 MediaWiki API）"** 的复选框：

```
☑️ 启用 Tools（AI 可调用 MediaWiki API）
```

**功能**：
- 勾选后，AI 可以调用 MediaWiki API 来搜索页面、获取内容等
- 取消勾选后，AI 只能进行普通对话，无法调用 API
- 默认已勾选

### 2. 工作原理

#### 步骤 1: 加载 Tools 定义

页面加载时，前端会自动加载所有可用的 tools 定义：

```javascript
// 在 ChatBot 初始化时自动调用
this.loadTools();

// 实现方式：
loadTools: function() {
  var api = new mw.Api();
  api.get({
    action: 'chatbot',
    action_type: 'tools'
  }).done(function(data) {
    this.tools = data.tools;  // 保存 tools 列表
    console.log('Loaded', this.tools.length, 'tools');
  });
}
```

#### 步骤 2: Tools 数据

Tools 存储在 `this.tools` 中，格式类似：

```javascript
[
  {
    type: 'function',
    function: {
      name: 'search_pages',
      description: '在 MediaWiki 中搜索页面标题',
      parameters: {
        type: 'object',
        properties: {
          search: {
            type: 'string',
            description: '要搜索的页面标题关键词'
          },
          limit: {
            type: 'number',
            description: '返回结果的最大数量'
          }
        },
        required: ['search']
      }
    }
  },
  // ... 更多 tools
]
```

#### 步骤 3: 发送消息给 LLM

当你发送消息时，前端会将 tools 信息一并发送给 LLM。

**注意**：目前 ChatBot 的后端 API（`ApiChatBot.php`）还没有实现将 tools 传递给 LLM，这个需要在 LLM 集成时完成。

## 如何测试 Tools

### 方法 1: 手动调用 Tool

你可以在浏览器控制台中手动调用工具：

```javascript
// 1. 创建 ChatBot 实例（如果还没有）
var chatbot = ...; // 从页面获取实例

// 2. 调用搜索工具
chatbot.callTool('search_pages', {
  search: 'Wikipedia',
  limit: 5
}).then(function(result) {
  console.log('搜索结果:', result);
});
```

### 方法 2: 通过 API 直接调用

```javascript
var api = new mw.Api();

// 获取 tools 列表
api.get({
  action: 'chatbot',
  action_type: 'tools'
}).done(function(data) {
  console.log('Tools:', data.tools);
});

// 调用特定的 tool
api.post({
  action: 'chatbot',
  action_type: 'call_tool',
  tool_name: 'search_pages',
  arguments: JSON.stringify({
    search: 'Wikipedia',
    limit: 10
  })
}).done(function(data) {
  console.log('Tool result:', data.tool_result);
});
```

## 可用的 Tools

前端支持以下 tools（定义在 `ApiChatBotTools.php` 中）：

### 1. search_pages - 搜索页面

```javascript
chatbot.callTool('search_pages', {
  search: 'Wikipedia',  // 搜索关键词
  limit: 10             // 结果数量限制
})
```

### 2. get_page_content - 获取页面原始内容

```javascript
chatbot.callTool('get_page_content', {
  title: 'Main Page'    // 页面标题
})
```

### 3. get_page_rendered - 获取页面 HTML

```javascript
chatbot.callTool('get_page_rendered', {
  title: 'Main Page'
})
```

### 4. search_content - 搜索内容

```javascript
chatbot.callTool('search_content', {
  search: 'MediaWiki',
  limit: 10
})
```

### 5. get_recent_changes - 获取最近更改

```javascript
chatbot.callTool('get_recent_changes', {
  limit: 50
})
```

### 6. get_categories - 获取分类

```javascript
chatbot.callTool('get_categories', {
  title: 'Main Page'
})
```

### 7. get_user_info - 获取用户信息

```javascript
chatbot.callTool('get_user_info', {})
```

## 实际使用示例

### 示例 1: 搜索页面

用户：帮我搜索 "Wikipedia" 相关的页面

前端处理流程：
1. 检查 `toolCallsEnabled` 是否为 true
2. 加载 tools 列表
3. LLM 可能会调用 `search_pages` tool
4. 前端调用 `callTool('search_pages', {...})`
5. 将结果返回给 LLM
6. LLM 总结并回复用户

### 示例 2: 获取页面内容

用户：给我看看 "Main Page" 的内容

前端处理流程：
1. LLM 调用 `get_page_content` tool
2. 前端执行：
   ```javascript
   chatbot.callTool('get_page_content', { title: 'Main Page' })
   ```
3. 返回 Wikitext 内容给 LLM
4. LLM 解析并展示给用户

## 调试

### 查看 Tools 是否加载成功

打开浏览器控制台，查看：

```javascript
// 查看 tools 列表
console.log('Tools:', chatbot.tools);

// 查看 tools 数量
console.log('Tools count:', chatbot.tools.length);

// 查看 tools 开关状态
console.log('Tools enabled:', chatbot.toolCallsEnabled);
```

### 手动测试 Tool 调用

```javascript
// 测试搜索功能
chatbot.callTool('search_pages', { search: 'test', limit: 5 })
  .then(result => console.log('Result:', result))
  .catch(error => console.error('Error:', error));
```

## 注意事项

### 1. Tools 加载时机

Tools 在页面加载时自动加载，大约需要 100-200ms。

### 2. 权限要求

某些 tools 可能需要特定权限：
- 搜索页面：通常需要 `read` 权限
- 获取内容：需要 `read` 权限
- 编辑页面（待实现）：需要 `edit` 权限

### 3. 错误处理

如果 tool 调用失败，前端会在控制台输出错误信息：

```javascript
console.error('Tool call failed:', error);
```

返回的结果会包含 `error` 字段：

```json
{
  "error": "Tool call failed"
}
```

### 4. 异步调用

所有 tool 调用都是异步的，使用 Promise：

```javascript
chatbot.callTool('search_pages', { search: 'test' })
  .then(function(result) {
    // 处理成功结果
    console.log('Success:', result);
  })
  .catch(function(error) {
    // 处理错误
    console.error('Error:', error);
  });
```

## 扩展开发

### 添加新的 Tool

1. 在 `ApiChatBotTools.php` 中添加工具定义
2. 在 `executeTool()` 中添加执行逻辑
3. 前端会自动加载新的 tool

### 自定义 Tool 调用

你可以在前端添加自定义的 tool 调用逻辑：

```javascript
// 在 ChatBot.prototype 中添加
customToolCall: function(toolName, args) {
  // 自定义逻辑
  console.log('Custom tool call:', toolName, args);
  return this.callTool(toolName, args);
}
```

## 相关文件

- `modules/chatbot.js` - 前端 JavaScript
- `includes/ApiChatBot.php` - 后端 API
- `includes/ApiChatBotTools.php` - Tools 定义和执行
- `includes/SpecialChatBot.php` - 特殊页面 UI
- `TOOLS_USAGE.md` - 详细使用文档

## 常见问题

**Q: Tools 加载失败怎么办？**

A: 检查：
1. 后端 API 是否正常工作
2. 网络连接是否正常
3. 控制台是否有错误信息

**Q: 如何禁用某个特定的 tool？**

A: 目前不支持选择性禁用。你可以：
1. 在后端 `getToolsDefinition()` 中移除不需要的 tool
2. 或者修改前端来过滤某些 tools

**Q: Tools 如何与 LLM 集成？**

A: 目前需要手动集成：
1. 获取 tools 列表
2. 将 tools 发送给 LLM API
3. 处理 LLM 返回的 tool calls
4. 执行相应的工具
5. 将结果返回给 LLM

**Q: 支持哪些 LLM？**

A: 支持任何支持 Function Calling 的 LLM：
- OpenAI GPT-4
- DeepSeek
- Claude
- 其他兼容的模型

## 参考资料

- [OpenAI Function Calling](https://platform.openai.com/docs/guides/function-calling)
- [MediaWiki API 文档](https://www.mediawiki.org/wiki/API)
- [TOOLS_USAGE.md](TOOLS_USAGE.md) - 详细使用文档
