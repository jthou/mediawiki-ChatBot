# MediaWiki API 转 LLM Tools 设计文档

## 概述

本文档说明如何将 MediaWiki 的 API 接口转换为 LLM 可以调用的 tools（工具）。

## 设计理念

### 1. Tools 格式（OpenAI Function Calling）

LLM tools 采用 OpenAI Function Calling 格式：

```json
{
  "type": "function",
  "function": {
    "name": "function_name",
    "description": "描述工具的功能",
    "parameters": {
      "type": "object",
      "properties": {
        "param_name": {
          "type": "string|number|boolean|array",
          "description": "参数说明"
        }
      },
      "required": ["param1", "param2"]
    }
  }
}
```

### 2. MediaWiki API 映射

MediaWiki API 提供了丰富的功能，我们需要将常用的功能映射为 LLM tools：

#### 基础功能

| MediaWiki API | LLM Tool 名称 | 功能描述 |
|---|---|---|
| `api.php?action=query&titles=xxx` | `search_pages` | 搜索页面 |
| `api.php?action=query&list=search&srsearch=xxx` | `search_content` | 搜索内容 |
| `api.php?action=parse&page=xxx` | `get_page_content` | 获取页面内容 |
| `api.php?action=query&prop=revisions&rvprop=content` | `get_page_revisions` | 获取页面修订历史 |
| `api.php?action=query&meta=userinfo` | `get_user_info` | 获取用户信息 |

#### 编辑功能

| MediaWiki API | LLM Tool 名称 | 功能描述 |
|---|---|---|
| `api.php?action=edit` | `edit_page` | 编辑页面 |
| `api.php?action=upload` | `upload_file` | 上传文件 |
| `api.php?action=watch` | `watch_page` | 监视页面 |

#### 查询功能

| MediaWiki API | LLM Tool 名称 | 功能描述 |
|---|---|---|
| `api.php?action=query&list=recentchanges` | `get_recent_changes` | 获取最近更改 |
| `api.php?action=query&list=allcategories` | `get_categories` | 获取所有分类 |
| `api.php?action=query&list=categorymembers` | `get_category_members` | 获取分类成员 |

## 实现方案

### 方案 1：直接在 ChatBot API 中实现 Tools

在 `ApiChatBot.php` 中添加一个新的 action 类型 `tools`，实现工具调用逻辑。

**优点**：
- 集中管理所有 tools
- 易于调试和维护
- 可以复用现有的认证机制

**缺点**：
- ChatBot API 变得复杂
- 需要实现一个完整的 tools 系统

### 方案 2：创建独立的 Tools API

创建一个新的 `ApiChatBotTools.php`，专门处理 tools 调用。

**优点**：
- 职责分离
- ChatBot API 保持简单
- Tools API 可以独立升级

**缺点**：
- 需要维护两个 API 模块
- 认证和权限逻辑需要重复实现

### 方案 3：生成 Tools 定义，由 LLM 直接调用 MediaWiki API

在 ChatBot 前端生成 tools 定义列表，让 LLM 直接调用 MediaWiki API。

**优点**：
- 实现最简单
- 不需要额外的后端代码
- LLM 可以直接调用官方 API

**缺点**：
- 需要处理 MediaWiki 的认证机制（CSRF token）
- 某些复杂操作（如编辑）需要额外的权限验证
- 错误处理比较复杂

## 推荐方案：混合方案

结合方案 1 和方案 3 的优点：

1. **简单查询操作**（读操作）：让 LLM 直接调用 MediaWiki API
   - 搜索页面
   - 获取页面内容
   - 获取分类信息
   - 等等

2. **复杂操作**（写操作）：通过 ChatBot API 代理调用
   - 编辑页面
   - 上传文件
   - 需要 CSRF token 的操作

## 实现步骤

### 步骤 1：创建 Tools 定义文件

创建 `ApiChatBotTools.php`，定义所有可用的 tools。

### 步骤 2：实现 Tools 调用处理

在 ChatBot 中处理 LLM 的工具调用请求，并将其映射到相应的 MediaWiki API 调用。

### 步骤 3：集成到 ChatBot 前端

在前端 JavaScript 中：
1. 获取 tools 定义列表
2. 将 tools 列表作为 system prompt 的一部分发送给 LLM
3. 处理 LLM 的 tool calls
4. 执行相应的 MediaWiki API 调用
5. 将结果返回给 LLM

## Tools 定义示例

### 示例 1：搜索页面

```json
{
  "type": "function",
  "function": {
    "name": "search_pages",
    "description": "在 MediaWiki 中搜索页面标题",
    "parameters": {
      "type": "object",
      "properties": {
        "search": {
          "type": "string",
          "description": "要搜索的页面标题关键词"
        },
        "limit": {
          "type": "number",
          "description": "返回结果的最大数量（默认 10）",
          "default": 10
        }
      },
      "required": ["search"]
    }
  }
}
```

对应的 MediaWiki API 调用：

```javascript
// 调用示例
api.get({
  action: 'query',
  list: 'search',
  srsearch: toolCall.arguments.search,
  srlimit: toolCall.arguments.limit || 10,
  format: 'json'
})
```

### 示例 2：获取页面内容

```json
{
  "type": "function",
  "function": {
    "name": "get_page_content",
    "description": "获取指定页面的内容",
    "parameters": {
      "type": "object",
      "properties": {
        "title": {
          "type": "string",
          "description": "页面标题"
        }
      },
      "required": ["title"]
    }
  }
}
```

对应的 MediaWiki API 调用：

```javascript
// 调用示例
api.get({
  action: 'parse',
  page: toolCall.arguments.title,
  prop: 'text',
  format: 'json'
})
```

### 示例 3：编辑页面（需要代理）

```json
{
  "type": "function",
  "function": {
    "name": "edit_page",
    "description": "编辑指定页面的内容",
    "parameters": {
      "type": "object",
      "properties": {
        "title": {
          "type": "string",
          "description": "页面标题"
        },
        "content": {
          "type": "string",
          "description": "新的页面内容（Wikitext 格式）"
        },
        "summary": {
          "type": "string",
          "description": "编辑摘要"
        }
      },
      "required": ["title", "content"]
    }
  }
}
```

对应的后端处理（在 ChatBot API 中）：

```php
// 需要 CSRF token 和权限验证
private function handleEditPage($params) {
    $title = $params['title'];
    $content = $params['content'];
    $summary = $params['summary'] ?? '';
    
    // 获取 CSRF token
    $csrfToken = $this->getCsrfToken();
    
    // 调用 MediaWiki API
    $result = $this->apiCall([
        'action' => 'edit',
        'title' => $title,
        'text' => $content,
        'summary' => $summary,
        'token' => $csrfToken,
    ]);
    
    return $result;
}
```

## 集成到 ChatBot

### 前端集成

修改 `chatbot.js`：

1. 获取 tools 定义
2. 在发送消息时包含 tools
3. 处理 LLM 的 tool calls
4. 执行相应的操作并返回结果

### 后端集成

修改 `ApiChatBot.php`：

1. 添加 `tools` action 类型
2. 实现 tools 调用处理逻辑
3. 处理需要额外权限的操作（如编辑、上传等）

## 安全考虑

1. **权限验证**：某些操作需要特定权限，确保权限检查
2. **CSRF 保护**：编辑操作需要 CSRF token
3. **输入验证**：验证用户输入，防止注入攻击
4. **速率限制**：限制 API 调用频率，防止滥用

## 使用示例

```javascript
// 用户：帮我搜索 "Wikipedia" 相关的页面

// LLM 会调用 tool
{
  "name": "search_pages",
  "arguments": {
    "search": "Wikipedia",
    "limit": 10
  }
}

// 前端执行 tool 调用
api.get({
  action: 'query',
  list: 'search',
  srsearch: 'Wikipedia',
  srlimit: 10,
  format: 'json'
}).done(function(data) {
  // 返回结果给 LLM
  return '找到了以下页面：' + JSON.stringify(data);
});

// LLM 总结结果并回复用户
```
