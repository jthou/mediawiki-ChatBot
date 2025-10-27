#!/bin/bash

# ChatBot 一键运行所有测试
# 运行 unit, functional, integration 所有测试

set -e  # 遇到错误立即退出

# 颜色定义
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# 测试结果
TOTAL_TESTS=0
TOTAL_PASSED=0
TOTAL_FAILED=0

# 获取脚本目录
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

echo "==================================================================="
echo "  ChatBot Extension - 运行所有测试"
echo "==================================================================="
echo ""
echo "当前目录: $SCRIPT_DIR"
echo ""

# 运行单个测试
run_test() {
    local category="$1"
    local test_file="$2"
    local description="$3"
    
    TOTAL_TESTS=$((TOTAL_TESTS + 1))
    
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo "[$TOTAL_TESTS] $category: $description"
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo ""
    
    if [ -f "$test_file" ]; then
        # 运行测试并捕获退出码
        bash "$test_file"
        local exit_code=$?
        
        if [ $exit_code -eq 0 ]; then
            echo -e "${GREEN}✓ PASS${NC}"
            TOTAL_PASSED=$((TOTAL_PASSED + 1))
        else
            echo -e "${RED}✗ FAIL${NC}"
            TOTAL_FAILED=$((TOTAL_FAILED + 1))
        fi
    else
        echo -e "${YELLOW}⚠ SKIP - 文件不存在: $test_file${NC}"
        TOTAL_FAILED=$((TOTAL_FAILED + 1))
    fi
    
    echo ""
}

# 运行PHPUnit测试
run_phpunit_test() {
    local description="$1"
    local filter="$2"
    
    TOTAL_TESTS=$((TOTAL_TESTS + 1))
    
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo "[$TOTAL_TESTS] PHPUnit: $description"
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo ""
    
    local phpunit_cmd="php ../../../maintenance/runTests.php --wiki=bitnami_mediawiki --filter $filter --no-output 2>/dev/null"
    
    if eval "$phpunit_cmd" > /tmp/chatbot_phpunit_output.txt 2>&1; then
        echo -e "${GREEN}✓ PASS${NC}"
        TOTAL_PASSED=$((TOTAL_PASSED + 1))
    else
        echo -e "${RED}✗ FAIL${NC}"
        echo "  查看详细输出: cat /tmp/chatbot_phpunit_output.txt"
        TOTAL_FAILED=$((TOTAL_FAILED + 1))
    fi
    
    echo ""
}

# 开始计时
START_TIME=$(date +%s)

echo -e "${BLUE}开始运行测试...${NC}"
echo ""

# 1. 单元测试
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${BLUE}第一层：单元测试 (Unit Tests)${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

run_test "Unit" "unit/test_tools_detailed.sh" "Tools详细功能测试 - 边界条件、错误处理、特殊字符"

# 2. 功能测试
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${BLUE}第二层：功能测试 (Functional Tests)${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

run_test "Functional" "functional/test_tools_smoke.sh" "Tools冒烟测试 - 所有tools的基本功能验证"

# 3. 集成测试
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${BLUE}第三层：集成测试 (Integration Tests)${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

run_test "Integration" "integration/test_conversation_flow.sh" "对话流程集成测试 - API端点、错误处理、响应格式"

run_phpunit_test "PHPUnit集成测试 - API基础设施" "ApiChatBotTest"

# 结束计时
END_TIME=$(date +%s)
ELAPSED_TIME=$((END_TIME - START_TIME))

# 汇总结果
echo "==================================================================="
echo "  测试汇总"
echo "==================================================================="
echo ""
echo "总测试套件: $TOTAL_TESTS"
echo -e "通过: ${GREEN}$TOTAL_PASSED${NC}"
echo -e "失败: ${RED}$TOTAL_FAILED${NC}"

if [ $TOTAL_TESTS -gt 0 ]; then
    PASS_RATE=$(printf "%.1f" $(echo "scale=1; $TOTAL_PASSED * 100 / $TOTAL_TESTS" | bc))
    echo "通过率: $PASS_RATE%"
fi

echo ""
echo "总耗时: $ELAPSED_TIME 秒"
echo ""

# 输出结果
if [ $TOTAL_FAILED -eq 0 ]; then
    echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    echo -e "${GREEN}  ✓ 所有测试通过！${NC}"
    echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    exit 0
else
    echo -e "${RED}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    echo -e "${RED}  ✗ 有测试失败，请检查日志${NC}"
    echo -e "${RED}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    exit 1
fi



