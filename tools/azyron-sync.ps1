param([switch]$Once)
Set-Location (Split-Path $PSScriptRoot)
if ($Once) { php tools/azyron-sync.php --once } else { php tools/azyron-sync.php }
exit $LASTEXITCODE
