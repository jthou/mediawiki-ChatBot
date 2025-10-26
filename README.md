# ChatBot Extension for MediaWiki

一个为MediaWiki设计的AI聊天机器人扩展，支持多个AI提供商和流式显示。

## 功能特性

- 🤖 AI聊天机器人界面
- 🔄 多AI提供商支持（DeepSeek、ZhipuAI）
- 📱 响应式设计
- 🌊 流式/非流式显示切换
- 🔒 用户权限控制
- 🌐 多语言支持
- 📊 调试日志

## 支持的AI提供商

### DeepSeek
- 模型：deepseek-chat
- API：https://api.deepseek.com

### ZhipuAI（智谱AI）
- 模型：glm-4.6
- API：https://open.bigmodel.cn

## 安装

1. 将扩展文件复制到 `extensions/ChatBot/` 目录
2. 在 `LocalSettings.php` 中添加：

```php
wfLoadExtension( 'ChatBot' );

// ChatBot 多模型配置
$wgChatBotProvider = 'deepseek'; // 可选: deepseek, zhipuai
$wgChatBotDeepSeekApiKey = 'your-deepseek-api-key'; // DeepSeek API密钥
$wgChatBotZhipuAiApiKey = 'your-zhipuai-api-key'; // ZhipuAI API密钥
```

## 配置

### 必需配置

- `$wgChatBotProvider`: AI提供商（deepseek 或 zhipuai）
- `$wgChatBotDeepSeekApiKey`: DeepSeek API密钥（使用DeepSeek时必需）
- `$wgChatBotZhipuAiApiKey`: ZhipuAI API密钥（使用ZhipuAI时必需）

### 可选配置

- `$wgChatBotModel`: 模型名称
  - DeepSeek: deepseek-chat
  - ZhipuAI: glm-4.6
- `$wgChatBotMaxTokens`: 最大令牌数（默认：2000）
- `$wgChatBotTemperature`: 温度参数（默认：0.7）

## 权限

- `chatbot-use`: 使用ChatBot功能的权限

## 使用方法

1. 访问 `Special:ChatBot` 页面
2. 选择流式/非流式显示模式
3. 在聊天界面中输入消息
4. AI会回复你的消息

## 技术特性

- 智能DNS解析（自动处理DNS问题）
- SSL证书自动处理
- 流式/非流式显示切换
- 多AI提供商支持
- 详细的调试日志
- 错误处理和用户友好的错误消息

## 文件结构

```
ChatBot/
├── extension.json          # 扩展配置
├── docs/                   # 文档目录
│   ├── PERMISSIONS.md      # 权限配置指南
│   ├── TOOLS.md            # Tools设计文档
│   ├── TOOLS_USAGE.md      # Tools使用指南
│   ├── TOOLS_SELECTION.md  # Tools选择功能说明
│   ├── FRONTEND_TOOLS_USAGE.md  # 前端Tools使用指南
│   ├── LOGGING.md          # 日志系统文档
│   ├── LOGGING_EXAMPLE.md  # 日志使用示例
│   ├── LOGGING_SYSTEM_SUMMARY.md  # 日志系统总结
│   ├── API_MISMATCHES.md   # API不匹配报告
│   └── TEST_RESULTS.md     # 测试结果
├── includes/
│   ├── SpecialChatBot.php  # 特殊页面
│   ├── ApiChatBot.php      # API模块
│   ├── ApiChatBotTools.php # Tools API
│   └── ChatBotLogger.php   # 日志系统
├── modules/
│   ├── chatbot.js         # 前端JavaScript
│   └── chatbot.css       # 样式文件
├── resources/
│   └── js/
│       └── ChatBotLogger.js  # 前端日志
├── i18n/                  # 国际化文件
├── tests/                 # 测试文件
└── README.md              # 说明文档
```

## 文档

详细的文档位于 `docs/` 目录：

- **[docs/README.md](docs/README.md)** - 文档索引和快速查找指南
- 权限配置、Tools API、日志系统等详细文档

## 开发

### 调试

调试日志会记录到：
- 主日志：`~/wiki/tmp/debug.log`
- ChatBot日志：`/opt/homebrew/var/www/mediawiki-1.42.7/debug.log`

### 查看日志

```bash
tail -f /opt/homebrew/var/www/mediawiki-1.42.7/debug.log
```

## 版本历史

- v1.0.0: 初始版本，支持基本的AI聊天功能
- v1.1.0: 添加流式SSE支持和多模型支持

## 许可证

GPL-2.0-or-later

## 作者

Justin