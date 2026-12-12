# Creates one GitHub issue per feature from docs/issues/*.md (needs the GitHub CLI: gh auth login).
# Run once from the repo root:  .\scripts\create-issues.ps1
# Safe to re-run: it skips an issue whose title already exists.
$ErrorActionPreference = 'Stop'
foreach ($l in @(@('feature', '0e8a16'), @('contract', 'd93f0b'), @('member-1', '1d76db'), @('member-2', '5319e7'), @('member-3', 'fbca04'), @('member-4', 'b60205'))) {
    gh label create $l[0] --color $l[1] --force | Out-Null
}
$existing = gh issue list --state all --limit 200 --json title | ConvertFrom-Json | ForEach-Object { $_.title }
foreach ($file in Get-ChildItem docs/issues/*.md) {
    $raw = Get-Content $file.FullName -Raw
    $title = [regex]::Match($raw, '(?m)^title: "(.+)"$').Groups[1].Value
    $labels = [regex]::Match($raw, '(?m)^labels: (.+)$').Groups[1].Value -replace '\s', ''
    $body = ($raw -replace '(?s)^---.*?---\r?\n', '')
    if ($existing -contains $title) { Write-Host "skip   $title"; continue }
    $tmp = New-TemporaryFile
    Set-Content -Path $tmp -Value $body -Encoding utf8
    gh issue create --title $title --label $labels --body-file $tmp | Out-Null
    Remove-Item $tmp
    Write-Host "created $title"
}
