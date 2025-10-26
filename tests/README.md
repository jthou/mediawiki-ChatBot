# ChatBot Tests

## 🚀 快速开始

```bash
# 一键运行所有测试
./run_all_tests.sh
```

这会运行：
- Unit测试 (15个)
- Functional测试 (14个)  
- Integration测试 (17个)

## 测试目录结构

```
tests/
├── README.md
├── unit/                          # 单元测试 - 单个tool的详细功能
│   └── test_tools_detailed.sh   # Tools详细功能测试（15个测试）
├── functional/                    # 功能测试 - 所有tools的基本功能
│   └── test_tools_smoke.sh      # Tools冒烟测试（14个测试）
└── integration/                   # 集成测试 - API端点和响应格式
    ├── ApiChatBotTest.php        # PHPUnit集成测试（10个测试）
    └── test_conversation_flow.sh # 对话流程集成测试（7个测试）
```

## 测试分类

### Unit Tests（单元测试）
- **位置**: `unit/`
- **测试对象**: 单个Tool的详细功能
- **内容**: 边界条件、错误处理、特殊字符、参数验证
- **文件**: `test_tools_detailed.sh` - 详细Tools测试

### Functional Tests（功能测试）
- **位置**: `functional/`
- **测试对象**: 所有Tools的基本功能
- **内容**: 所有10个tools的基本调用验证
- **文件**: `test_tools_smoke.sh` - Tools冒烟测试

### Integration Tests（集成测试）
- **位置**: `integration/`
- **测试对象**: API端点和响应格式
- **内容**: 
  - `ApiChatBotTest.php` - PHPUnit基础设施测试
  - `test_conversation_flow.sh` - 对话流程集成测试

## 运行测试

### 单元测试
```bash
# 运行详细的Tools测试
./unit/test_tools_detailed.sh
```

### 功能测试
```bash
# 运行Tools冒烟测试
./functional/test_tools_smoke.sh
```

### 集成测试
```bash
# 运行对话流程集成测试
./integration/test_conversation_flow.sh

# 运行PHPUnit集成测试
php ../../maintenance/runTests.php --wiki=bitnami_mediawiki --filter ApiChatBotTest
```

### 运行所有测试
```bash
# 1. 单元测试
./unit/test_tools_detailed.sh

# 2. 功能测试
./functional/test_tools_smoke.sh

# 3. 集成测试
./integration/test_conversation_flow.sh
php ../../maintenance/runTests.php --wiki=bitnami_mediawiki --filter ApiChatBotTest
```

## 详细文档

详细的测试说明文档在 `docs/` 目录：
- [docs/TESTS_README.md](../docs/TESTS_README.md) - 完整测试文档
- [docs/TEST_FILES_REORG.md](../docs/TEST_FILES_REORG.md) - 文件整理记录
