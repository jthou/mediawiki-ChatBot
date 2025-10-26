# Tools 选择功能说明

## 功能概述

ChatBot 现在支持 **Tools 选择功能**，用户可以通过前端的开关来控制 AI 是否使用 MediaWiki API 工具。

## 工作流程

### 1. 前端选择

用户在界面上可以看到一个 **"启用 Tools"** 开关：

```
☑️ 🛠️ 启用 Tools
```

- **勾选**：AI 可以使用 MediaWiki API 工具（搜索页面、获取内容等）
- **取消勾选**：AI 只能进行普通对话，不使用工具

### 2. 数据流

```
用户输入消息
    ↓
前端检查 toolCallsEnabled 状态
    ↓
后端调用 LLM API（如果启用，会带上 tools 列表）
    ↓
LLM 可能调用工具（如 search_pages）
    ↓
前端执行工具调用
    ↓
返回结果给 LLM
    ↓
LLM 生成最终回复
```

### 3. 是否需要前端选择？

**答案：看实现方案**

#### 方案 A: 前端不显示开关（当前未实现）

- LLM 始终可以使用 tools
- 简化的用户界面
- 无法控制响应时间

#### 方案 B: 前端显示开关（当前实现）

- 用户可以控制是否使用 tools
- 响应时间由用户决定
- 更灵活的体验

## 当前实现（方案 B）

### 前端代码

在 `chatbot.js` 中：

```javascript
// 启用/禁用 Tools
this.toolCallsEnabled = true; // 默认启用

// Tools 开关事件
var toolsToggle = $( '#chatbot-tools-toggle' );
toolsToggle.on( 'change', function () {
  self.toolCallsEnabled = $( this ).is( ':checked' );
  console.log( 'Tools enabled:', self.toolCallsEnabled );
});
```

### 使用场景

**启用 Tools 的情况**：
- 需要搜索 MediaWiki 内容
- 需要获取页面信息
- 需要实时数据

**禁用 Tools 的情况**：
- 只想要快速对话
- 不需要访问 MediaWiki API
- 测试基础聊天功能

## 后续集成

目前 Tools 的定义已经加载到前端，但还需要：

1. **后端集成**：在 `ApiChatBot.php` 中调用 LLM API 时传递 tools
2. **Tool Calls 处理**：处理 LLM 返回的 tool_calls 请求
3. **结果返回**：将工具执行结果返回给 LLM

## 建议

建议保留前端 Tools 开关，因为：

1. **用户体验更好**：用户可以根据需要选择
2. **灵活性高**：可以选择快速对话或功能增强
3. **便于调试**：可以对比有无 tools 的差异

## 使用示例

### 启用 Tools

```javascript
// 用户勾选 "启用 Tools"
// chatbot.toolCallsEnabled = true

// 发送消息
chatbot.sendMessage("搜索 Wikipedia 相关页面");

// 后端调用 LLM，带上 tools 列表
// LLM 返回 tool_calls: [{ name: "search_pages", arguments: {...} }]

// 前端执行工具
chatbot.callTool("search_pages", { search: "Wikipedia" });

// 返回结果给 LLM
// LLM 生成最终回复
```

### 禁用 Tools

```javascript
// 用户取消 "启用 Tools"
// chatbot.toolCallsEnabled = false

// 发送消息
chatbot.sendMessage("搜索 Wikipedia 相关页面");

// 后端调用 LLM，不带上 tools 列表
// LLM 直接回复（不会调用工具）

// 返回简单回复给用户
```

## 总结

- 前端 Tools 开关已经实现 ✅
- 用户可以控制是否使用 Tools ✅
- 后端集成 LLM 的 tools 调用（待实现）
