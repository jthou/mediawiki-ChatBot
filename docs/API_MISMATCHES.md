# ChatBot API 设计不匹配报告

## 概述
该文档列出了前端页面功能与后端 API 设计之间的不匹配问题。

## 1. Tools 参数未传递到 LLM API

### 问题
- 前端可以加载 tools 定义 (`loadTools()`)
- 前端可以启用/禁用 tools (`toolCallsEnabled`)
- 但后端调用 LLM API 时，没有传递 tools 参数

### 位置
- 前端: `modules/chatbot.js` - `sendToBackend()` 未传递 tools
- 后端: `includes/ApiChatBot.php` - `callDeepSeekAPI()` 和 `callZhipuAiAPI()` 未包含 tools

### 影响
- LLM 无法使用 tools 功能
- tools 开关实际上没有任何效果

## 2. Tool Calls 执行缺失

### 问题
- 后端没有处理 LLM 返回的 `tool_calls`
- 没有执行被调用的工具
- 没有将工具执行结果返回给 LLM

### 位置
- 后端: `includes/ApiChatBot.php` - 缺少工具调用处理逻辑
- 虽然有 `handleCallTool()` 方法，但它只处理手动调用，不处理 LLM 自动调用

### 需要实现
1. 检测 LLM 响应中的 `tool_calls`
2. 遍历 tool_calls，执行每个工具
3. 收集所有工具执行结果
4. 将结果发送回 LLM 进行进一步处理

## 3. 前端缺少 Tools UI 信息展示

### 问题
- 前端有 tools 下拉框，但只显示工具名称
- 没有显示工具说明
- 用户不知道每个工具的用途

### 位置
- 前端: `modules/chatbot.js` - `displayToolsList()` 只设置了 title 属性

### 建议
- 在下拉框下方添加工具描述
- 或创建工具详情弹窗

## 4. Tools 开关实际功能未实现

### 问题
- `toolCallsEnabled` 变量存在，但从未使用
- 无论开关如何，都不会影响 LLM 是否使用 tools

### 位置
- 前端: `modules/chatbot.js` - `toolCallsEnabled` 只在事件处理中使用
- 后端: 不接收 tools 参数

### 需要
- 将 `toolCallsEnabled` 状态传递到后端
- 后端根据该状态决定是否传递 tools 给 LLM

## 5. 流式模式与 Tools 冲突

### 问题
- 流式模式下，LLM 可能返回多个 tool_calls
- 当前实现无法处理流式响应中的工具调用

### 影响
- 流式模式时 tools 功能无法工作
- 需要在非流式模式下使用 tools

## 修复优先级

### 高优先级
1. **在 LLM API 调用时传递 tools 参数** (高)
   - 修改 `callDeepSeekAPI()` 和 `callZhipuAiAPI()`
   - 修改 `sendToBackend()` 传递 tools

2. **实现 Tool Calls 执行逻辑** (高)
   - 检测 LLM 响应中的 tool_calls
   - 执行工具并返回结果

### 中优先级
3. **Tools 开关功能** (中)
   - 将开关状态传递到后端
   - 根据状态决定是否传递 tools

4. **流式模式兼容性** (中)
   - 处理流式响应中的 tool_calls
   - 或禁用流式模式下的 tools

### 低优先级
5. **UI 改进** (低)
   - 改善工具描述显示
   - 添加工具详情

## 建议的实施步骤

1. 在 `sendToBackend()` 中添加 tools 传递逻辑
2. 在 API 请求中包含 tools（基于 toolCallsEnabled）
3. 在 LLM API 调用函数中添加 tools 参数
4. 实现 tool_calls 检测和执行逻辑
5. 实现结果返回给 LLM 的循环
6. 测试完整的工具调用流程

