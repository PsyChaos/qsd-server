#!/bin/bash

BASE_URL="http://localhost:8001/qsd"

echo "==================================="
echo "QSD Server - Full Test Suite"
echo "==================================="
echo ""

# Test 1: Get single user
echo "1. Get User by ID:"
curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/json" \
  -d '{"query": "get User { id: 1, fields: [id, name, email, role] }"}' | jq '.data, .meta.executionTime'
echo ""

# Test 2: List all users
echo "2. List All Users:"
curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/json" \
  -d '{"query": "list User { fields: [id, name, email] }"}' | jq '.data, .meta.executionTime'
echo ""

# Test 3: List with filters
echo "3. List Users with Filter (role: admin):"
curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/json" \
  -d '{"query": "list User { where: { role: \"admin\" }, fields: [id, name, role] }"}' | jq '.data, .meta.executionTime'
echo ""

# Test 4: Custom action - ban user
echo "4. Call Custom Action - Ban User:"
curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/json" \
  -d '{"query": "call User.ban { id: 2, args: { reason: \"Spam\" } }"}' | jq '.data, .meta.executionTime'
echo ""

# Test 5: Custom action - promote user
echo "5. Call Custom Action - Promote User:"
curl -s -X POST "$BASE_URL" \
  -H "Content-Type: application/json" \
  -d '{"query": "call User.promote { id: 3, args: { role: \"moderator\" } }"}' | jq '.data, .meta.executionTime'
echo ""

echo "==================================="
echo "Tests Completed!"
echo "==================================="
