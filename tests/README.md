# ChatBot Tests

## 测试脚本

- **test_api_comprehensive.sh** - 完整API测试（14个测试）
- **test_tools_detailed.sh** - 详细Tools测试（15个测试）
- **phpunit/integration/ApiChatBotTest.php** - PHPUnit集成测试（10个测试）

## 运行测试

```bash
# 完整API测试
./test_api_comprehensive.sh

# 详细Tools测试
./test_tools_detailed.sh

# PHPUnit测试
php ../../maintenance/runTests.php --wiki=bitnami_mediawiki --filter ApiChatBotTest
```

## 详细文档

详细的测试说明文档在 `docs/` 目录：
- [docs/TESTS_README.md](../docs/TESTS_README.md) - 完整测试文档
- [docs/TEST_FILES_REORG.md](../docs/TEST_FILES_REORG.md) - 文件整理记录
