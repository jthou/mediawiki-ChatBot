# 为 MediaWiki 构建可用的 LLM ChatBot Tools

> **项目仓库**: [https://github.com/jthou/mediawiki-ChatBot](https://github.com/jthou/mediawiki-ChatBot)

## 概述

本文档介绍如何为 MediaWiki ChatBot 扩展创建 Tools，使 LLM 能够调用 MediaWiki API 执行各种操作（如搜索页面、获取内容、查看分类等）。

### 本文档内容包括

1. **LLM 如何选择 Tools**：工作原理和决策机制
2. **创建新 Tool**：从定义到实现的完整流程
3. **设计最佳实践**：确保 LLM 能正确选择和使用你的 tool
4. **示例与调试**：实际案例和问题排查

---

## 第一部分：OpenAI Function Calling 机制

ChatBot 扩展使用 **OpenAI Function Calling** 标准接口，让 LLM 能够调用 MediaWiki 功能。

### 基本流程

```text
用户提问
   ↓
发送消息 + Tools 定义给 LLM API
   ↓
LLM 返回 tool_call 请求
   ↓
后端执行 tool 并返回结果
   ↓
LLM 基于结果生成最终回复
```

### Tool 定义格式（OpenAI 标准）

```json
{
  "type": "function",
  "function": {
    "name": "search_pages",
    "description": "在 MediaWiki 中搜索页面标题。返回匹配的页面列表。",
    "parameters": {
      "type": "object",
      "properties": {
        "search": {
          "type": "string",
          "description": "搜索关键词"
        },
        "limit": {
          "type": "number",
          "default": 10
        }
      },
      "required": ["search"]
    }
  }
}
```

### Tool 调用机制

1. **前端获取 Tools 定义**
   ```bash
   GET /api.php?action=chatbot&action_type=tools
   ```

2. **发送请求给 LLM**
   ```json
   {
     "messages": [...],
     "tools": [...]  // Tools 定义
   }
   ```

3. **LLM 返回 tool_call**
   ```json
   {
     "tool_calls": [{
       "function": {
         "name": "search_pages",
         "arguments": "{\"search\":\"MediaWiki\"}"
       }
     }]
   }
   ```

4. **执行 Tool 并返回结果给 LLM**

### 重要提示

LLM 通过 **tool 的 description 字段**来判断是否调用该 tool。因此描述必须清晰准确。

---

## 第二部分：ChatBot Tools 架构

### 架构组成

```text
ChatBot Tools 架构
    │
    ├─ ApiChatBotTools.php
    │   ├─ getToolsDefinition()   # Tool 定义
    │   └─ executeTool()          # Tool 执行
    │
    └─ ApiChatBot.php
        └─ handleChat()           # 集成 LLM + Tools
```

### 1. Tools 定义

位置：`includes/ApiChatBotTools.php` 的 `getToolsDefinition()` 方法

```php
public static function getToolsDefinition() {
    return [
        [
            'type' => 'function',
            'function' => [
                'name' => 'tool_name',           // Tool 名称
                'description' => '工具描述',      // ⚠️ 最重要：LLM 据此选择
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'param_name' => [
                            'type' => 'string',
                            'description' => '参数描述'
                        ]
                    ],
                    'required' => ['param_name']  // 必需参数
                ]
            ]
        ],
        // 更多 tools...
    ];
}
```

### 2. Tool 执行

位置：`includes/ApiChatBotTools.php` 的 `executeTool()` 方法

```php
public static function executeTool($toolName, $arguments) {
    $services = MediaWikiServices::getInstance();
    
    switch ($toolName) {
        case 'tool_name':
            return self::implementationMethod($services, $arguments);
        
        default:
            return ['error' => 'Unknown tool: ' . $toolName];
    }
}
```

---

## 第三部分：如何创建新的 Tool（实战步骤）

### 步骤 1: 定义 Tool Schema

在 `getToolsDefinition()` 数组中添加新定义：

```php
[
    'type' => 'function',
    'function' => [
        'name' => 'search_files',
        'description' => '在 wiki 中搜索文件（图片、文档等）。返回匹配的文件列表，包含文件名、大小、上传时间等信息。',
        'parameters' => [
            'type' => 'object',
            'properties' => [
                'filename' => [
                    'type' => 'string',
                    'description' => '要搜索的文件名或关键词'
                ],
                'limit' => [
                    'type' => 'number',
                    'description' => '返回结果的最大数量（默认 10）',
                    'default' => 10
                ]
            ],
            'required' => ['filename']
        ]
    ]
]
```

**关键点**：
- `name`：使用动词+名词格式（`search_*`, `get_*`, `create_*`）
- `description`：详细说明功能、输入、输出
- `required`：明确必需参数

### 步骤 2: 添加执行逻辑

在 `executeTool()` 中添加：

```php
case 'search_files':
    return self::searchFiles($services, $arguments);
```

### 步骤 3: 实现 Tool 方法

```php
/**
 * 搜索文件
 */
private static function searchFiles($services, $arguments) {
    $filename = $arguments['filename'] ?? '';
    $limit = intval($arguments['limit'] ?? 10);
    
    // 参数验证
    if (empty($filename)) {
        return ['error' => 'Filename is required'];
    }
    
    // 使用 MediaWiki Services
    $dblb = $services->getDBLoadBalancer();
    $db = $dblb->getConnectionRef(DB_REPLICA);
    
    // 查询文件
    $res = $db->newSelectQueryBuilder()
        ->select(['img_name', 'img_size', 'img_timestamp'])
        ->from('image')
        ->where(['img_name' => new \LikeValue($filename)])
        ->limit($limit)
        ->caller(__METHOD__)
        ->fetchResultSet();
    
    $files = [];
    foreach ($res as $row) {
        $files[] = [
            'name' => $row->img_name,
            'size' => $row->img_size,
            'timestamp' => $row->img_timestamp
        ];
    }
    
    // 返回标准格式
    return [
        'files' => $files,
        'count' => count($files)
    ];
}
```

**关键点**：
- 使用 `$services->getService()` 获取 MediaWiki 服务
- 验证输入参数
- 返回标准格式：`['data' => ..., 'count' => ...]` 或 `['error' => ...]`

---

## 第四部分：Tool 设计最佳实践（确保 LLM 能正确使用）

### 1. 命名规范

**格式要求：**

- ✅ 使用小写字母和下划线：`search_pages`, `get_page_content`
- ✅ 动词+名词格式：`get_*`, `search_*`, `create_*`, `update_*`, `delete_*`
- ❌ 避免驼峰命名：`searchPages`

### 2. 描述质量

描述是 LLM 选择 tool 的唯一依据，必须：

#### ✅ 好的描述要素

```php
'description' => '在 MediaWiki 中搜索页面标题。支持关键词搜索，返回匹配的页面标题和 URL 列表。'
```

**好的描述应包含三个要素：**

- **功能**：做什么（搜索页面）
- **输入**：需要什么（关键词）
- **输出**：返回什么（页面列表）

#### ❌ 差的描述

```php
'description' => '搜索'                    // 太简单
'description' => 'get page'               // 语法错误
'description' => '执行数据库SELECT查询'    // 技术术语
```

### 3. 参数设计（必需的 vs 可选的）

```php
'parameters' => [
    'type' => 'object',
    'properties' => [
        // 必需参数
        'title' => [
            'type' => 'string',
            'description' => '页面标题'
        ],
        // 可选参数（提供默认值）
        'limit' => [
            'type' => 'number',
            'description' => '返回结果的最大数量（默认 10）',
            'default' => 10
        ]
    ],
    'required' => ['title']  // 明确必需参数
]
```

### 4. 返回格式

统一的返回格式便于 LLM 理解：

```php
// 成功返回
return [
    'results' => $data,
    'count' => count($data),
    'total' => $total  // 可选
];

// 错误返回
return [
    'error' => '错误信息',
    'details' => '详细说明'  // 可选
];
```

### 5. 使用 MediaWiki Services

```php
// 获取服务
$services = MediaWikiServices::getInstance();

// 常用服务
$titleFactory = $services->getTitleFactory();         // 标题
$wikiPageFactory = $services->getWikiPageFactory();   // 页面
$parser = $services->getParser();                     // 解析
$dblb = $services->getDBLoadBalancer();               // 数据库
$pageStore = $services->getPageStore();                // 页面存储
```

---

## 第五部分：完整实战示例：创建 get_page_history Tool

### 示例：创建 `get_page_history` Tool

#### 1. 定义 Schema

```php
[
    'type' => 'function',
    'function' => [
        'name' => 'get_page_history',
        'description' => '获取页面的编辑历史记录。返回最近的编辑历史，包括编辑时间、用户名、编辑注释、文件大小等信息。需要提供页面标题。',
        'parameters' => [
            'type' => 'object',
            'properties' => [
                'title' => [
                    'type' => 'string',
                    'description' => '页面标题'
                ],
                'limit' => [
                    'type' => 'number',
                    'description' => '返回历史记录的数量（默认 10）',
                    'default' => 10
                ]
            ],
            'required' => ['title']
        ]
    ]
]
```

#### 2. 添加执行逻辑

```php
// 在 executeTool() 中添加
case 'get_page_history':
    return self::getPageHistory($services, $arguments);
```

#### 3. 实现方法

```php
/**
 * 获取页面编辑历史
 */
private static function getPageHistory($services, $arguments) {
    $title = $arguments['title'] ?? '';
    $limit = intval($arguments['limit'] ?? 10);
    
    if (empty($title)) {
        return ['error' => 'Title is required'];
    }
    
    $titleFactory = $services->getTitleFactory();
    $revisionStore = $services->getRevisionStore();
    $userFactory = $services->getUserFactory();
    
    // 获取页面
    $titleObj = $titleFactory->newFromText($title);
    if (!$titleObj || !$titleObj->exists()) {
        return ['error' => 'Page not found: ' . $title];
    }
    
    // 获取修订历史
    $revisionIds = $revisionStore->getRevisionIdsForPage(
        $titleObj->getId(),
        $limit
    );
    
    $history = [];
    foreach ($revisionIds as $revId) {
        $revision = $revisionStore->getRevisionById($revId);
        if (!$revision) continue;
        
        $user = $userFactory->newFromUserIdentity($revision->getUser());
        
        $history[] = [
            'rev_id' => $revision->getId(),
            'timestamp' => $revision->getTimestamp(),
            'user' => $user->getName(),
            'comment' => $revision->getComment() ? $revision->getComment()->text : '',
            'size' => $revision->getSize()
        ];
    }
    
    return [
        'title' => $titleObj->getFullText(),
        'history' => $history,
        'count' => count($history)
    ];
}
```

---

## 第六部分：测试、调试与问题排查

### 1. 检查 Tool 定义

```bash
curl 'http://your-wiki/api.php?action=chatbot&action_type=tools&format=json'
```

应该返回包含你新添加 tool 的 JSON 列表。

### 2. 测试 Tool 执行

```bash
curl 'http://your-wiki/api.php?action=chatbot&action_type=call_tool&format=json' \
  --data 'tool_name=search_pages&arguments={"search":"MediaWiki","limit":5}'
```

### 3. 查看日志

```bash
tail -f logs/[ChatBot]_debug.log
```

日志会显示：
- 调用的 tool 名称
- 传入的参数
- 执行结果

### 常见问题

| 问题 | 原因 | 解决方法 |
|------|------|---------|
| Tool 不显示 | 未添加到 `getToolsDefinition()` | 添加定义并清除缓存 |
| LLM 不调用 | 描述不清晰 | 改进 description |
| 执行失败 | 参数验证错误 | 检查参数处理逻辑 |
| 权限错误 | 用户没有权限 | 检查权限配置 |

---

## 现有 Tools 列表

当前可用的 tools（参考 `ApiChatBotTools.php`）：

1. **search_pages** - 搜索页面标题
2. **get_page_content** - 获取页面原始内容
3. **get_page_rendered** - 获取页面渲染后的 HTML
4. **search_content** - 在内容中搜索
5. **get_recent_changes** - 获取最近更改
6. **get_categories** - 获取页面分类
7. **get_all_categories** - 获取所有分类
8. **get_user_info** - 获取用户信息
9. **get_all_pages** - 获取所有页面
10. **get_subpages** - 获取子页面

---

## 参考资源

- **项目仓库**: [https://github.com/jthou/mediawiki-ChatBot](https://github.com/jthou/mediawiki-ChatBot)
- [MediaWiki API 文档](https://www.mediawiki.org/wiki/API)
- [MediaWiki Services](https://www.mediawiki.org/wiki/Manual:MediaWikiServices)
- [ChatBot 扩展文档](../README.md)
- [OpenAI Function Calling](https://platform.openai.com/docs/guides/function-calling)
- [Zhipu AI Tools](https://open.bigmodel.cn/dev/api#tools)
