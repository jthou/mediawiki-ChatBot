#!/bin/bash

# 测试 get_all_pages 工具

BASE_URL="http://www.jthou.com/mediawiki"
API_URL="${BASE_URL}/api.php"

echo "========================================="
echo "测试 get_all_pages 工具"
echo "========================================="
echo ""

# 测试 1: 获取所有页面（默认限制）
echo "测试 1: 获取所有页面（默认限制 100）"
curl -X POST "${API_URL}?format=json" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "action=chatbot" \
  -d "action_type=call_tool" \
  -d "tool_name=get_all_pages" \
  -d "arguments={}" \
  -s 2>/dev/null | jq '.tool_result'

echo ""
echo ""

# 测试 2: 获取所有页面（限制 10）
echo "测试 2: 获取所有页面（限制 10）"
curl -X POST "${API_URL}?format=json" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "action=chatbot" \
  -d "action_type=call_tool" \
  -d "tool_name=get_all_pages" \
  -d "arguments={\"limit\":10}" \
  -s 2>/dev/null | jq '.tool_result'

echo ""
echo ""

# 测试 3: 获取主命名空间的页面（namespace=0）
echo "测试 3: 获取主命名空间页面"
curl -X POST "${API_URL}?format=json" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "action=chatbot" \
  -d "action_type=call_tool" \
  -d "tool_name=get_all_pages" \
  -d "arguments={\"limit\":10,\"namespace\":0}" \
  -s 2>/dev/null | jq '.tool_result'

echo ""
echo ""

# 测试 4: 使用 offset 分页（从第 10 条开始，取 10 条）
echo "测试 4: 使用 offset 分页（offset=10, limit=5）"
curl -X POST "${API_URL}?format=json" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "action=chatbot" \
  -d "action_type=call_tool" \
  -d "tool_name=get_all_pages" \
  -d "arguments={\"limit\":5,\"offset\":10}" \
  -s 2>/dev/null | jq '.tool_result'

echo ""
echo ""

# 测试 5: 使用 offset 和 namespace 组合
echo "测试 5: 使用 offset 和 namespace 组合（主命名空间，从第 5 条开始）"
curl -X POST "${API_URL}?format=json" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "action=chatbot" \
  -d "action_type=call_tool" \
  -d "tool_name=get_all_pages" \
  -d "arguments={\"limit\":5,\"offset\":5,\"namespace\":0}" \
  -s 2>/dev/null | jq '.tool_result'

echo ""
echo ""

echo "========================================="
echo "测试完成"
echo "========================================="
