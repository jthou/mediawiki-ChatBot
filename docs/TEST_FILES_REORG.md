# ChatBot Tests 文件整理总结

## 📋 整理概述

删除过时的测试脚本，保留最全面和最新的测试文件。

## ✅ 保留的文件

### 1. test_api_comprehensive.sh
- **状态**: ✅ 保留
- **大小**: 7.8K
- **用途**: 完整API集成测试
- **测试数**: 14个
- **涵盖**: 所有API端点和tools的基本调用

### 2. test_tools_detailed.sh
- **状态**: ✅ 保留
- **大小**: 7.5K
- **用途**: 详细Tools测试
- **测试数**: 15个
- **涵盖**: 边界条件、错误处理、特殊字符

### 3. phpunit/integration/ApiChatBotTest.php
- **状态**: ✅ 保留
- **用途**: PHPUnit集成测试
- **测试数**: 10个
- **涵盖**: MediaWiki集成、日志系统

### 4. README.md
- **状态**: ✅ 新建
- **用途**: 测试文档说明
- **内容**: 文件说明、运行方式、测试策略

## ❌ 删除的文件

以下过时或功能重复的测试文件已删除：

### 1. test_api_simple.sh
- **原因**: 简单测试，功能完全包含在test_api_comprehensive.sh中
- **替代**: test_api_comprehensive.sh

### 2. test_api_debug_simple.sh
- **原因**: 单一测试，功能包含在test_tools_detailed.sh中
- **替代**: test_tools_detailed.sh

### 3. test_api_debug.sh
- **原因**: 调试脚本，功能包含在test_tools_detailed.sh中
- **替代**: test_tools_detailed.sh

### 4. test_api_with_tools.sh
- **原因**: Tools参数测试，功能包含在test_tools_detailed.sh中
- **替代**: test_tools_detailed.sh

### 5. test_get_all_pages.sh
- **原因**: 单一工具测试，功能包含在test_tools_detailed.sh中
- **替代**: test_tools_detailed.sh

### 6. test_api.php
- **原因**: PHP简单测试，功能包含在ApiChatBotTest.php中
- **替代**: ApiChatBotTest.php

## 📊 整理前后对比

### 整理前
```
tests/
├── phpunit/
│   └── integration/
│       └── ApiChatBotTest.php
├── test_api_comprehensive.sh
├── test_api_debug_simple.sh  ❌
├── test_api_debug.sh          ❌
├── test_api_simple.sh         ❌
├── test_api_with_tools.sh     ❌
├── test_get_all_pages.sh      ❌
└── test_api.php               ❌

总计: 8个文件
```

### 整理后
```
tests/
├── README.md                  ✅ 新建
├── phpunit/
│   └── integration/
│       └── ApiChatBotTest.php
├── test_api_comprehensive.sh  ✅
└── test_tools_detailed.sh     ✅

总计: 4个文件
```

## 🎯 整理原则

1. **删除重复功能** - 单一测试的内容已合并到综合测试中
2. **保留最全面版本** - comprehensive 和 detailed 两个互补的完整测试
3. **保留基础设施测试** - PHPUnit测试保留
4. **添加文档说明** - README.md 说明每个文件的作用

## 📈 测试覆盖

### 保留的测试覆盖

| 测试文件 | 覆盖范围 | 测试数 |
|---------|---------|-------|
| test_api_comprehensive.sh | 所有API和tools基本功能 | 14个 |
| test_tools_detailed.sh | 边界条件、错误处理、特殊场景 | 15个 |
| ApiChatBotTest.php | MediaWiki集成、日志系统 | 10个 |
| **总计** | **完整功能覆盖** | **39个** |

## 🚀 运行测试

### 运行完整测试套件

```bash
cd /opt/homebrew/var/www/mediawiki-1.42.7/extensions/ChatBot/tests

# 1. 完整API测试
./test_api_comprehensive.sh

# 2. 详细Tools测试
./test_tools_detailed.sh

# 3. PHPUnit测试
php ../../maintenance/runTests.php --wiki=bitnami_mediawiki --filter ApiChatBotTest
```

### 单独运行特定测试

```bash
# 只测试核心API
./test_api_comprehensive.sh

# 只测试Tools详细功能
./test_tools_detailed.sh

# 只测试基础设施
php ../../maintenance/runTests.php --wiki=bitnami_mediawiki --filter ApiChatBotTest
```

## 📝 测试文档

详细的测试说明请查看 [tests/README.md](README.md)

## 📅 整理时间

- **日期**: 2025-10-26
- **状态**: ✅ 完成
- **删除**: 6个过时文件
- **保留**: 3个核心测试文件
- **新建**: 1个说明文档

