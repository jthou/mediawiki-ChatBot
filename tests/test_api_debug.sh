#!/bin/bash

# Debug script to test failed APIs and see exact error messages

API_URL="http://localhost/mediawiki/api.php"
echo "================================================================================"
echo "ChatBot API 调试测试 - 查看失败 API 的错误信息"
echo "================================================================================"
echo ""

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "测试 1: get_page_content"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
response=$(curl -s "${API_URL}?action=chatbot&action_type=call_tool&tool_name=get_page_content&arguments={\"title\":\"Main Page\"}&format=json")
echo "$response" | python3 -m json.tool 2>/dev/null || echo "$response"
echo ""

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "测试 2: get_page_rendered"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
response=$(curl -s "${API_URL}?action=chatbot&action_type=call_tool&tool_name=get_page_rendered&arguments={\"title\":\"Main Page\"}&format=json")
echo "$response" | python3 -m json.tool 2>/dev/null || echo "$response"
echo ""

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "测试 3: get_recent_changes"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
response=$(curl -s "${API_URL}?action=chatbot&action_type=call_tool&tool_name=get_recent_changes&arguments={}&format=json")
echo "$response" | python3 -m json.tool 2>/dev/null || echo "$response"
echo ""

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "测试 4: get_categories"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
response=$(curl -s "${API_URL}?action=chatbot&action_type=call_tool&tool_name=get_categories&arguments={\"title\":\"Main Page\"}&format=json")
echo "$response" | python3 -m json.tool 2>/dev/null || echo "$response"
echo ""

