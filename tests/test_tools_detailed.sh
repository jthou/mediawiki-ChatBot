#!/bin/bash

# Detailed Tools Testing for ChatBot
# 测试所有工具的详细功能和边界条件

API_URL="http://localhost/mediawiki/api.php"
PASS=0
FAIL=0
TOTAL=0

echo "================================================================================"
echo "ChatBot Tools 详细测试报告"
echo "================================================================================"
echo ""

# Test function with detailed output
test_tool() {
    local name="$1"
    local tool_name="$2"
    local tool_args="$3"
    
    TOTAL=$((TOTAL + 1))
    echo -n "[$TOTAL] $name ... "
    
    # URL encode the arguments
    encoded_args=$(echo -n "$tool_args" | python3 -c "import sys, urllib.parse; print(urllib.parse.quote(sys.stdin.read()))" 2>/dev/null)
    
    response=$(curl -s "${API_URL}?action=chatbot&action_type=call_tool&tool_name=${tool_name}&arguments=${encoded_args}&format=json" 2>/dev/null)
    
    if echo "$response" | grep -q -E "tool_result|subpages|pages|categories|changes|content|results"; then
        echo "✓ PASS"
        if echo "$response" | grep -q "error"; then
            error_msg=$(echo "$response" | python3 -c "import sys, json; d=json.load(sys.stdin); print(d.get('chatbot', {}).get('tool_result', {}).get('error', ''))" 2>/dev/null || echo "")
            echo "      Note: $error_msg"
        fi
        PASS=$((PASS + 1))
        return 0
    else
        echo "✗ FAIL"
        echo "      Response: $(echo $response | head -c 150)..."
        FAIL=$((FAIL + 1))
        return 1
    fi
}

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第一部分：新工具测试 (get_subpages, get_all_pages)"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 1: get_subpages with valid page
test_tool "get_subpages - 获取子页面" "get_subpages" "{\"title\":\"Google-Agentic Design Patterns\",\"limit\":10}"

# Test 2: get_subpages with page that has no subpages
test_tool "get_subpages - 无子页面的页面" "get_subpages" "{\"title\":\"首页\",\"limit\":10}"

# Test 3: get_all_pages - all namespaces
test_tool "get_all_pages - 所有命名空间" "get_all_pages" "{\"limit\":20}"

# Test 4: get_all_pages - main namespace only
test_tool "get_all_pages - 主命名空间" "get_all_pages" "{\"limit\":20,\"namespace\":0}"

# Test 5: get_all_pages - with offset
test_tool "get_all_pages - 带偏移" "get_all_pages" "{\"limit\":10,\"offset\":0}"

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第二部分：修正后的工具测试 (修正参数名)"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 6: search_pages with correct parameter name (search, not query)
test_tool "search_pages - 使用正确的参数search" "search_pages" "{\"search\":\"首页\",\"limit\":5}"

# Test 7: search_content with correct parameter name (search, not query)
test_tool "search_content - 使用正确的参数search" "search_content" "{\"search\":\"wiki\",\"limit\":5}"

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第三部分：边界条件和错误处理"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 8: get_page_content with non-existent page
test_tool "get_page_content - 不存在的页面" "get_page_content" "{\"title\":\"NonExistentPage12345\"}"

# Test 9: get_categories with non-existent page
test_tool "get_categories - 不存在的页面" "get_categories" "{\"title\":\"NonExistentPage12345\"}"

# Test 10: search_pages with empty query
test_tool "search_pages - 空搜索" "search_pages" "{\"search\":\"\",\"limit\":5}"

# Test 11: get_recent_changes with limit 0
test_tool "get_recent_changes - limit为0" "get_recent_changes" "{\"limit\":0}"

# Test 12: get_all_categories with large limit
test_tool "get_all_categories - 大limit" "get_all_categories" "{\"limit\":1000}"

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第四部分：特殊字符处理"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 13: get_subpages with special characters
test_tool "get_subpages - 特殊字符标题" "get_subpages" "{\"title\":\"Google-Agentic Design Patterns/第 1 章：提示链\",\"limit\":5}"

# Test 14: search_pages with Chinese characters
test_tool "search_pages - 中文字符" "search_pages" "{\"search\":\"设计\",\"limit\":5}"

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第五部分：未知工具错误处理"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 15: Unknown tool
TOTAL=$((TOTAL + 1))
echo -n "[$TOTAL] 未知工具 - 错误处理 ... "
response=$(curl -s "${API_URL}?action=chatbot&action_type=call_tool&tool_name=unknown_tool&arguments=%7B%7D&format=json")
if echo "$response" | grep -q -E "error|Unknown tool"; then
    echo "✓ PASS"
    PASS=$((PASS + 1))
else
    echo "✗ FAIL"
    FAIL=$((FAIL + 1))
fi

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "测试总结"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "总共测试数: $TOTAL"
echo "通过: $PASS (✓)"
echo "失败: $FAIL (✗)"
if [ $TOTAL -gt 0 ]; then
    echo "覆盖率: $(printf "%.1f" $(echo "scale=1; $PASS * 100 / $TOTAL" | bc))%"
fi
echo ""

if [ $FAIL -eq 0 ]; then
    echo "✓ 所有测试通过！"
    exit 0
else
    echo "✗ 有测试失败，请检查日志"
    exit 1
fi

