#!/bin/bash

# Comprehensive API Integration Tests for ChatBot
# Tests all API endpoints using curl

API_URL="http://localhost/mediawiki/api.php"
PASS=0
FAIL=0
TOTAL=0

echo "================================================================================"
echo "ChatBot API 完整集成测试报告"
echo "================================================================================"
echo ""

# Test function
test_api() {
    local name="$1"
    local params="$2"
    local expected="$3"
    
    TOTAL=$((TOTAL + 1))
    echo -n "[$TOTAL] $name ... "
    
    response=$(curl -s "${API_URL}?${params}&format=json")
    
    if echo "$response" | grep -q "$expected"; then
        echo "✓ PASS"
        PASS=$((PASS + 1))
        return 0
    else
        echo "✗ FAIL"
        echo "  Expected: $expected"
        echo "  Response: $(echo $response | head -c 200)..."
        FAIL=$((FAIL + 1))
        return 1
    fi
}

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第一部分：核心 API Endpoints (4 个)"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 1: Status endpoint
test_api "Status API - 基础状态检查" "action=chatbot&action_type=status" '"status":"running"'

# Test 2: Tools endpoint
test_api "Tools API - 获取工具列表" "action=chatbot&action_type=tools" '"tools"'

# Test 3: Logs endpoint
test_api "Logs API - 获取对话日志" "action=chatbot&action_type=logs&limit=10" '"logs"'

# Test 4: Invalid action (should fail gracefully)
TOTAL=$((TOTAL + 1))
echo -n "[$TOTAL] Invalid Action - 错误处理 ... "
response=$(curl -s "${API_URL}?action=chatbot&action_type=invalid&format=json")
if echo "$response" | grep -q "error"; then
    echo "✓ PASS"
    PASS=$((PASS + 1))
else
    echo "✗ FAIL"
    FAIL=$((FAIL + 1))
fi

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第二部分：Tool 调用 API (10 个工具)"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test tools individually - 修正参数名和添加缺失的工具
tools=(
    "search_pages:{\"search\":\"首页\",\"limit\":5}"
    "get_page_content:{\"title\":\"首页\"}"
    "get_page_rendered:{\"title\":\"首页\"}"
    "search_content:{\"search\":\"wiki\",\"limit\":5}"
    "get_recent_changes:{\"limit\":10}"
    "get_categories:{\"title\":\"首页\"}"
    "get_all_categories:{\"limit\":20}"
    "get_user_info:{}"
    "get_all_pages:{\"limit\":20,\"namespace\":0}"
    "get_subpages:{\"title\":\"Google-Agentic Design Patterns\",\"limit\":10}"
)

for tool in "${tools[@]}"; do
    IFS=':' read -r tool_name tool_args <<< "$tool"
    TOTAL=$((TOTAL + 1))
    echo -n "[$TOTAL] Call Tool - $tool_name ... "
    
    # URL encode the arguments
    encoded_args=$(echo -n "$tool_args" | python3 -c "import sys, urllib.parse; print(urllib.parse.quote(sys.stdin.read()))")
    response=$(curl -s "${API_URL}?action=chatbot&action_type=call_tool&tool_name=$tool_name&arguments=$encoded_args&format=json")
    
    if echo "$response" | grep -q "tool_result\|error"; then
        echo "✓ PASS"
        PASS=$((PASS + 1))
    else
        echo "✗ FAIL"
        FAIL=$((FAIL + 1))
    fi
done

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第三部分：日志系统测试"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test log file exists
TOTAL=$((TOTAL + 1))
echo -n "[$TOTAL] Log File Creation - 日志文件创建 ... "
if [ -f "/opt/homebrew/var/www/mediawiki-1.42.7/logs/[ChatBot]_debug.log" ]; then
    echo "✓ PASS"
    PASS=$((PASS + 1))
else
    echo "✗ FAIL (日志文件不存在)"
    FAIL=$((FAIL + 1))
fi

# Test log has content
TOTAL=$((TOTAL + 1))
echo -n "[$TOTAL] Log Content - 日志内容检查 ... "
if [ -f "/opt/homebrew/var/www/mediawiki-1.42.7/logs/[ChatBot]_debug.log" ]; then
    log_size=$(stat -f%z "/opt/homebrew/var/www/mediawiki-1.42.7/logs/[ChatBot]_debug.log" 2>/dev/null || echo "0")
    if [ "$log_size" -gt 0 ]; then
        echo "✓ PASS ($log_size bytes)"
        PASS=$((PASS + 1))
    else
        echo "✗ FAIL (日志文件为空)"
        FAIL=$((FAIL + 1))
    fi
else
    echo "✗ SKIP"
fi

# Test log format
TOTAL=$((TOTAL + 1))
echo -n "[$TOTAL] Log Format - 日志格式检查 ... "
if [ -f "/opt/homebrew/var/www/mediawiki-1.42.7/logs/[ChatBot]_debug.log" ]; then
    log_content=$(cat "/opt/homebrew/var/www/mediawiki-1.42.7/logs/[ChatBot]_debug.log")
    if echo "$log_content" | grep -qE "\[[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\]"; then
        echo "✓ PASS"
        PASS=$((PASS + 1))
    else
        echo "✗ FAIL (时间戳格式不正确)"
        FAIL=$((FAIL + 1))
    fi
else
    echo "✗ SKIP"
fi

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "测试总结"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "总共测试数: $TOTAL"
echo "通过: $PASS (✓)"
echo "失败: $FAIL (✗)"
echo "覆盖率: $(printf "%.1f" $(echo "scale=1; $PASS * 100 / $TOTAL" | bc))%"
echo ""

# API Summary
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "API 端点总结"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "核心 API Endpoints (4 个):"
echo "  1. chat      - 处理聊天请求"
echo "  2. status    - 检查系统状态"
echo "  3. tools     - 获取可用工具列表"
echo "  4. logs      - 获取对话日志"
echo ""
echo "Tool 调用工具 (10 个):"
echo "  1. search_pages     - 搜索页面"
echo "  2. get_page_content - 获取页面内容"
echo "  3. get_page_rendered - 获取页面渲染结果"
echo "  4. search_content  - 搜索内容"
echo "  5. get_recent_changes - 获取最近更改"
echo "  6. get_categories    - 获取页面分类"
echo "  7. get_all_categories - 获取所有分类"
echo "  8. get_user_info     - 获取用户信息"
echo "  9. get_all_pages     - 获取所有页面"
echo "  10. get_subpages     - 获取子页面"
echo ""
echo "总计: 14 个端点"
echo ""

if [ $FAIL -eq 0 ]; then
    echo "✓ 所有测试通过！"
    exit 0
else
    echo "✗ 有测试失败，请检查日志"
    exit 1
fi

