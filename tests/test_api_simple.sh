#!/bin/bash

# Simple API Integration Tests for ChatBot
# Tests API endpoints using curl

API_URL="http://localhost/mediawiki/api.php"
PASS=0
FAIL=0

echo "ChatBot API Integration Tests"
echo "=============================="
echo ""

# Test function
test_api() {
    local name="$1"
    local params="$2"
    local expected="$3"
    
    echo -n "[TEST] $name ... "
    
    response=$(curl -s "${API_URL}?${params}&format=json")
    
    if echo "$response" | grep -q "$expected"; then
        echo "✓ PASS"
        PASS=$((PASS + 1))
        return 0
    else
        echo "✗ FAIL"
        echo "  Response: $response"
        FAIL=$((FAIL + 1))
        return 1
    fi
}

# Test 1: Status endpoint
test_api "Status endpoint" "action=chatbot&action_type=status" '"status":"running"'

# Test 2: Tools endpoint
test_api "Tools endpoint" "action=chatbot&action_type=tools" '"tools"'

# Test 3: Logs endpoint
test_api "Logs endpoint" "action=chatbot&action_type=logs&limit=10" '"logs"'

echo ""
echo "=============================="
echo "Results: $PASS passed, $FAIL failed"

if [ $FAIL -eq 0 ]; then
    echo "✓ All tests passed!"
    exit 0
else
    echo "✗ Some tests failed"
    exit 1
fi

