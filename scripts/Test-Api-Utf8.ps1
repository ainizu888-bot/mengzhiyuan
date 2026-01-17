param(
  [string]$BaseUrl = "http://127.0.0.1:8000/api",
  [string]$InviteCode = "PLATFORM001"
)

$ErrorActionPreference = "Stop"

[Console]::InputEncoding = [System.Text.UTF8Encoding]::new()
[Console]::OutputEncoding = [System.Text.UTF8Encoding]::new()

$email = "utf8test" + (Get-Random) + "@example.com"
$cnName = "$([char]0x6D4B)$([char]0x8BD5)$([char]0x7528)$([char]0x6237)"
$payload = @{
  name = $cnName
  email = $email
  password = "123456"
  invite_code = $InviteCode
} | ConvertTo-Json -Depth 10

$bytes = [System.Text.Encoding]::UTF8.GetBytes($payload)

Write-Host ("Register: " + $email) -ForegroundColor Cyan

$res = Invoke-RestMethod -Method Post -Uri ($BaseUrl + "/auth/register") -ContentType "application/json; charset=utf-8" -Body $bytes
$res | ConvertTo-Json -Depth 10
