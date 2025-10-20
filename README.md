# ChatBot Extension for MediaWiki

一个为MediaWiki设计的AI聊天机器人扩展，集成了DeepSeek API。

## 功能特性

- 🤖 AI聊天机器人界面
- 🔗 DeepSeek API集成
- 📱 响应式设计
- 🔒 用户权限控制
- 🌐 多语言支持
- 📊 调试日志

## 安装

1. 将扩展文件复制到 `extensions/ChatBot/` 目录
2. 在 `LocalSettings.php` 中添加：

```php
wfLoadExtension( 'ChatBot' );

// 配置DeepSeek API
$wgChatBotApiKey = 'your-deepseek-api-key';
$wgChatBotModel = 'deepseek-chat';
$wgChatBotMaxTokens = 2000;
$wgChatBotTemperature = 0.7;
```

## 配置

### 必需配置

- `$wgChatBotApiKey`: DeepSeek API密钥

### 可选配置

- `$wgChatBotModel`: 模型名称（默认：deepseek-chat）
- `$wgChatBotMaxTokens`: 最大令牌数（默认：2000）
- `$wgChatBotTemperature`: 温度参数（默认：0.7）

## 权限

- `chatbot-use`: 使用ChatBot功能的权限

## 使用方法

1. 访问 `Special:ChatBot` 页面
2. 在聊天界面中输入消息
3. AI会回复你的消息

## 技术特性

- 智能DNS解析（自动处理DNS问题）
- SSL证书自动处理
- 详细的调试日志
- 错误处理和用户友好的错误消息

## 文件结构

```
ChatBot/
├── extension.json          # 扩展配置
├── includes/
│   ├── SpecialChatBot.php  # 特殊页面
│   └── ApiChatBot.php      # API模块
├── modules/
│   ├── chatbot.js         # 前端JavaScript
│   └── chatbot.css       # 样式文件
├── i18n/                  # 国际化文件
└── README.md              # 说明文档
```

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

## 许可证

GPL-2.0-or-later

## 作者

Justin