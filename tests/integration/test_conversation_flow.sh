#!/bin/bash

# ChatBot Conversation Flow Integration Tests
# 测试完整的对话流程和API集成

API_URL="http://localhost/mediawiki/api.php"
PASS=0
FAIL=0
TOTAL=0

echo "================================================================================"
echo "ChatBot 对话流程集成测试"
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
echo "第一部分：基础API端点集成测试"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 1: Status endpoint
test_api "Status endpoint" "action=chatbot&action_type=status" '"status":"running"'

# Test 2: Tools list endpoint  
test_api "Tools list endpoint" "action=chatbot&action_type=tools" '"tools"'

# Test 3: Logs endpoint
test_api "Logs endpoint" "action=chatbot&action_type=logs&limit=10" '"logs"'

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第二部分：错误处理和边界条件"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 4: Invalid action type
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

# Test 5: Missing required parameters
TOTAL=$((TOTAL + 1))
echo -n "[$TOTAL] Missing Parameters - 参数验证 ... "
response=$(curl -s "${API_URL}?action=chatbot&format=json")
if echo "$response" | grep -q -E "error|invalid"; then
    echo "✓ PASS"
    PASS=$((PASS + 1))
else
    echo "✗ FAIL"
    FAIL=$((FAIL + 1))
fi

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "第三部分：API响应格式验证"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Test 6: Status response structure
TOTAL=$((TOTAL + 1))
echo -n "[$TOTAL] Status Response Structure ... "
response=$(curl -s "${API_URL}?action=chatbot&action_type=status&format=json")
if echo "$response" | python3 -c "import sys, json; d=json.load(sys.stdin); assert 'status' in d or 'chatbot' in d; assert isinstance(d.get('status') or d.get('chatbot', {}).get('status'), dict)" 2>/dev/null; then
    echo "✓ PASS"
    PASS=$((PASS + 1))
else
    echo "✗ FAIL"
    echo "  Response: $(echo $response | head -c 200)..."
    FAIL=$((FAIL + 1))
fi

# Test 7: Tools response structure
TOTAL=$((TOTAL + 1))
echo -n "[$TOTAL] Tools Response Structure ... "
response=$(curl -s "${API_URL}?action=chatbot&action_type=tools&format=json")
if echo "$response" | python3 -c "import sys, json; d=json.load(sys.stdin); assert 'tools' in d or 'chatbot' in d" 2>/dev/null; then
    echo "✓ PASS"
    PASS=$((PASS + 1))
else
    echo "✗ FAIL"
    echo "  Response: $(echo $response | head -c 200)..."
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

