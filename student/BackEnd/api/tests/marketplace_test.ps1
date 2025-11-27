# PowerShell test script for marketplace ad purchase flow (demo)
# Usage: Run in PowerShell after starting PHP server serving project root.

$base = 'http://localhost:8000'

Write-Host '1) Registering test user (if needed)'
# Adjust registration endpoint and payload to match your register.php
$reg = Invoke-RestMethod -Uri "$base/BackEnd/api/auth/register.php" -Method Post -Body (@{first_name='Test'; last_name='User'; email='testuser@example.com'; password='P@ssw0rd!'; student_number='S1000'} | ConvertTo-Json) -ContentType 'application/json' -ErrorAction SilentlyContinue
Write-Host "Register response: $($reg | ConvertTo-Json -Depth 3)"

Write-Host '2) Logging in'
$loginRes = Invoke-RestMethod -Uri "$base/BackEnd/api/auth/login.php" -Method Post -Body (@{email='testuser@example.com'; password='P@ssw0rd!'} | ConvertTo-Json) -ContentType 'application/json' -SessionVariable session
Write-Host "Login response: $($loginRes | ConvertTo-Json -Depth 3)"

Write-Host '3) Create marketplace item'
$item = Invoke-RestMethod -Uri "$base/FrontEnd/forums/marketplace.html" -Method Get -SessionVariable session -ErrorAction SilentlyContinue
# Use API to create item
$create = Invoke-RestMethod -Uri "$base/BackEnd/api/marketplace/create_item.php" -Method Post -Body (@{title='Test Item'; price=100; desc='Demo item'} | ConvertTo-Json) -ContentType 'application/json' -WebSession $session -ErrorAction SilentlyContinue
Write-Host "Create item response: $($create | ConvertTo-Json -Depth 3)"

Write-Host '4) Buy ad (record purchase)'
$buy = Invoke-RestMethod -Uri "$base/BackEnd/api/marketplace/buy_ad.php" -Method Post -Body (@{amount=100; durationDays=7; marketingAccount='+260777217146'; schoolAccount='+260700000000'} | ConvertTo-Json) -ContentType 'application/json' -WebSession $session -ErrorAction SilentlyContinue
Write-Host "Buy response: $($buy | ConvertTo-Json -Depth 3)"

if($buy.success){
    $pid = $buy.purchaseId
    Write-Host "5) Simulate callback to mark paid for purchase $pid"
    $sim = Invoke-RestMethod -Uri "$base/BackEnd/api/marketplace/simulate_callback.php" -Method Post -Body (@{purchaseId=$pid; transactionId=('SIM'+(Get-Random -Maximum 1000000))} | ConvertTo-Json) -ContentType 'application/json' -WebSession $session -ErrorAction SilentlyContinue
    Write-Host "Simulate callback response: $($sim | ConvertTo-Json -Depth 3)"

    Write-Host "6) List purchases"
    $list = Invoke-RestMethod -Uri "$base/BackEnd/api/marketplace/list_purchases.php" -Method Get -WebSession $session -ErrorAction SilentlyContinue
    Write-Host ($list | ConvertTo-Json -Depth 5)
} else {
    Write-Host 'Buy failed; aborting'
}
