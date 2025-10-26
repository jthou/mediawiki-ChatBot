# ChatBot 测试文件说明

## 测试脚本

### 1. test_api_comprehensive.sh - 完整API测试

**用途**: 测试所有ChatBot API端点和Tools的完整功能

**包含测试**:
- 核心API Endpoints (4个): status, tools, logs, invalid action
- Tool调用API (10个): 所有10个tools的调用
- 日志系统测试 (3个): 日志文件创建、内容、格式

**总测试数**: 14个

**运行方式**:
```bash
./test_api_comprehensive.sh
```

### 2. test_tools_detailed.sh - 详细Tools测试

**用途**: 详细测试每个工具的边界条件和特殊场景

**包含测试**:
- 新工具测试 (5个): get_subpages, get_all_pages
- 修正后的参数测试 (2个): search_pages, search_content
- 边界条件测试 (5个): 不存在的页面、空搜索、limit=0、大limit
- 特殊字符测试 (2个): 中文、斜杠、冒号
- 错误处理测试 (1个): 未知工具

**总测试数**: 15个

**运行方式**:
```bash
./test_tools_detailed.sh
```

### 3. phpunit/integration/ApiChatBotTest.php - PHPUnit集成测试

**用途**: MediaWiki PHPUnit集成测试

**包含测试**:
- testApiModuleExists - API模块注册测试
- testStatusAction - 状态端点测试
- testToolsAction - 工具列表测试
- testLogsAction - 日志端点测试
- testLogFileCreation - 日志文件创建测试
- testLogsDirectoryCreation - 日志目录创建测试
- testApiResponseFormat - API响应格式测试
- testMultipleConsecutiveCalls - 多次连续调用测试
- testLogTimestamps - 日志时间戳测试
- testLogAppending - 日志追加测试

**总测试数**: 10个

**运行方式**:
```bash
php maintenance/runTests.php --wiki=bitnami_mediawiki --filter ApiChatBotTest
```

## 测试策略

### 覆盖率

- **test_api_comprehensive.sh**: 覆盖所有API端点和所有tools的基本调用
- **test_tools_detailed.sh**: 覆盖边界条件、错误处理、特殊字符等详细场景
- **ApiChatBotTest.php**: 覆盖MediaWiki集成、日志系统等基础设施

### 测试层次

1. **单元测试** - PHPUnit测试（基础设施、日志）
2. **集成测试** - comprehensive测试（完整功能）
3. **详细测试** - detailed测试（边界条件、特殊场景）

## 运行所有测试

```bash
# 1. 运行完整API测试
./test_api_comprehensive.sh

# 2. 运行详细Tools测试
./test_tools_detailed.sh

# 3. 运行PHPUnit测试
php maintenance/runTests.php --wiki=bitnami_mediawiki --filter ApiChatBotTest
```

## 注意事项

1. 所有测试脚本需要服务器运行在 `http://localhost/mediawiki/api.php`
2. 确保ChatBot扩展已正确安装和配置
3. 某些测试需要存在的页面（如"首页"）
4. Python3需要安装用于JSON解析

## 已删除的过时测试

以下测试文件已删除（功能已合并到上述保留的测试中）:

- ❌ test_api_simple.sh - 简单测试（功能已包含在comprehensive中）
- ❌ test_api_debug_simple.sh - 调试脚本（功能已包含在detailed中）
- ❌ test_api_debug.sh - 调试测试（功能已包含在detailed中）
- ❌ test_api_with_tools.sh - Tools参数测试（功能已包含在detailed中）
- ❌ test_get_all_pages.sh - 单一工具测试（功能已包含在detailed中）
- ❌ test_api.php - PHP简单测试（功能已包含在PHPUnit中）

## 历史记录

- 2025-10-26: 整理测试文件，删除过时的单一功能测试脚本
- 保留3个核心测试文件：完整测试、详细测试、PHPUnit测试

