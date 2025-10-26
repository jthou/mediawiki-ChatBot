# ChatBot API 权限配置指南

## 概述

ChatBot 扩展提供了灵活的权限控制系统，允许您控制谁可以使用不同的 API 功能。

## 权限类型

### 1. `chatbot-use` - 基本聊天权限

控制谁可以使用聊天功能。

#### 默认配置
```php
// 允许登录用户使用
$wgGroupPermissions['user']['chatbot-use'] = true;

// 禁止匿名用户使用
$wgGroupPermissions['*']['chatbot-use'] = false;
```

#### 允许所有人使用
```php
$wgGroupPermissions['*']['chatbot-use'] = true;
```

#### 只允许管理员使用
```php
$wgGroupPermissions['user']['chatbot-use'] = false;
$wgGroupPermissions['sysop']['chatbot-use'] = true;
```

#### 允许特定用户组使用
```php
// 仅允许编辑者使用
$wgGroupPermissions['editor']['chatbot-use'] = true;
$wgGroupPermissions['user']['chatbot-use'] = false;
```

## API 端点权限

不同的 API 端点有不同的权限要求：

### 1. `chat` - 聊天功能
- **需要权限**: `chatbot-use`
- **用途**: 发送聊天消息给 LLM
- **配置**: 在 `LocalSettings.php` 中设置

### 2. `status` - 状态检查
- **需要权限**: 无（所有用户）
- **用途**: 检查 ChatBot 系统状态
- **配置**: 无需特殊配置

### 3. `tools` - 获取工具列表
- **需要权限**: 无（所有用户）
- **用途**: 获取可用的 LLM 工具列表
- **配置**: 无需特殊配置

### 4. `logs` - 获取对话日志
- **需要权限**: 无（所有用户）
- **用途**: 查看对话历史
- **配置**: 无需特殊配置

### 5. `call_tool` - 调用工具
- **需要权限**: 无（所有用户）
- **用途**: 执行特定的工具（如搜索页面等）
- **配置**: 无需特殊配置

## 完整权限配置示例

### 开发环境（完全开放）
```php
// LocalSettings.php

// ChatBot 配置
wfLoadExtension( 'ChatBot' );
$wgChatBotDeepSeekApiKey = 'your-api-key';

// 允许所有人使用
$wgGroupPermissions['*']['chatbot-use'] = true;
$wgGroupPermissions['user']['chatbot-use'] = true;
$wgGroupPermissions['sysop']['chatbot-use'] = true;
```

### 生产环境（严格控制）
```php
// LocalSettings.php

// ChatBot 配置
wfLoadExtension( 'ChatBot' );
$wgChatBotDeepSeekApiKey = 'your-api-key';

// 只允许登录用户和管理员使用
$wgGroupPermissions['*']['chatbot-use'] = false;
$wgGroupPermissions['user']['chatbot-use'] = true;
$wgGroupPermissions['sysop']['chatbot-use'] = true;
```

### 企业内部（仅管理员）
```php
// LocalSettings.php

// ChatBot 配置
wfLoadExtension( 'ChatBot' );
$wgChatBotDeepSeekApiKey = 'your-api-key';

// 只有管理员可以使用
$wgGroupPermissions['*']['chatbot-use'] = false;
$wgGroupPermissions['user']['chatbot-use'] = false;
$wgGroupPermissions['sysop']['chatbot-use'] = true;
```

## 权限检查流程

```php
// 在 ApiChatBot.php 中
public function execute() {
    $params = $this->extractRequestParams();
    $action = $params['action_type'] ?? 'chat';
    
    // 只有 chat action 需要权限检查
    if ( $action === 'chat' && !$this->getUser()->isAllowed( 'chatbot-use' ) ) {
        $this->dieWithError( 'chatbot-permission-denied' );
    }
    
    // 其他 action 不需要权限检查
    // ...
}
```

## 权限错误处理

当用户没有权限时，API 会返回错误：

```json
{
  "error": {
    "code": "permissiondenied",
    "info": "chatbot-permission-denied",
    "*": "..."
  }
}
```

## 测试权限配置

### 1. 检查当前用户权限
```bash
curl "http://localhost/mediawiki/api.php?action=query&meta=userinfo&format=json"
```

### 2. 测试 ChatBot 权限
```bash
# 作为匿名用户测试
curl "http://localhost/mediawiki/api.php?action=chatbot&action_type=chat&message=test&format=json"

# 应该返回权限错误（如果配置为禁止匿名用户）
```

### 3. 查看权限配置
检查日志文件查看权限检查情况：
```bash
tail -f /opt/homebrew/var/www/mediawiki-1.42.7/logs/[ChatBot]_debug.log
```

## 高级权限配置

### 基于 IP 的权限控制
```php
// LocalSettings.php

$wgGroupPermissions['*']['chatbot-use'] = false;

// 允许特定 IP 使用
if ( $_SERVER['REMOTE_ADDR'] === '192.168.1.100' ) {
    $wgGroupPermissions['*']['chatbot-use'] = true;
}
```

### 基于用户名的权限控制
```php
// LocalSettings.php

// 在请求处理前检查
$wgHooks['UserGetRights'][] = function( $user, &$rights ) {
    // 允许特定用户使用
    $allowedUsers = ['Admin', 'TestUser'];
    if ( in_array( $user->getName(), $allowedUsers ) ) {
        $rights[] = 'chatbot-use';
    }
};
```

## 安全建议

1. **生产环境**: 禁止匿名用户使用 chat 功能
2. **API Key 保护**: 将 API Key 存储在安全位置
3. **日志监控**: 定期检查日志文件发现异常使用
4. **速率限制**: 考虑添加请求频率限制

## 故障排除

### 问题：匿名用户无法使用 ChatBot
**解决**: 确保设置了 `$wgGroupPermissions['*']['chatbot-use'] = true;`

### 问题：权限检查不工作
**解决**: 
1. 检查 `LocalSettings.php` 配置
2. 清除 MediaWiki 缓存
3. 重启 Web 服务器

### 问题：某些用户组无法使用
**解决**: 确保该用户组在权限配置中存在

## 参考

- [MediaWiki 权限系统](https://www.mediawiki.org/wiki/Manual:User_rights_and_groups)
- [扩展开发权限](https://www.mediawiki.org/wiki/Manual:Extension_registration#Defining_permissions)

