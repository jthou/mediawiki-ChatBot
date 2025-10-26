#!/bin/bash

# Test API with tools parameters
# Tests the new tools and tool_calls_enabled parameters

API_URL="http://localhost/mediawiki/api.php"

echo "=========================================="
echo "ChatBot API Tools 参数测试"
echo "=========================================="
echo ""

# Test 1: Get tools list
echo "[1] 获取 tools 列表"
response=$(curl -s "${API_URL}?action=chatbot&action_type=tools&format=json")
tool_count=$(echo "$response" | python3 -c "import sys, json; d=json.load(sys.stdin); print(len(d.get('tools', [])))" 2>/dev/null || echo "0")
echo "  找到 $tool_count 个 tools"
echo ""

# Test 2: Test sending message WITHOUT tools
echo "[2] 发送消息（不使用 tools）"
response=$(curl -s "${API_URL}?action=chatbot&action_type=chat&message=test&tool_calls_enabled=false&format=json" | python3 -m json.tool 2>&1 | head -20)
echo "$response"
echo ""

# Test 3: Test sending message WITH tools
echo "[3] 发送消息（使用 tools）- 先获取 tools"
tools_response=$(curl -s "${API_URL}?action=chatbot&action_type=tools&format=json")
tools_data=$(echo "$tools_response" | python3 -c "import sys, json; d=json.load(sys.stdin); print(json.dumps(d.get('tools', [])))" 2>/dev/null)

if [ -n "$tools_data" ]; then
    echo "  Tools 数据获取成功，共 $(echo "$tools_data" | python3 -c "import sys, json; print(len(json.load(sys.stdin)))") 个 tools"
else
    echo "  无法获取 tools 数据"
fi

echo ""
echo "测试完成"

