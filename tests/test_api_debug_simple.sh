#!/bin/bash

API_URL="http://localhost/mediawiki/api.php"

echo "测试 get_page_content:"
curl -s "${API_URL}?action=chatbot&action_type=call_tool&tool_name=get_page_content&arguments={\"title\":\"Main Page\"}&format=json"
echo -e "\n\n"

