param([string]$NewName = 'Escanleon')

$ErrorActionPreference = 'Stop'
$source = [IO.Path]::GetFullPath((Split-Path -Parent $PSScriptRoot))
$parent = Split-Path -Parent $source
if ($NewName -ne 'Escanleon') { throw 'This script only renames the project to Escanleon.' }
$target = [IO.Path]::GetFullPath((Join-Path $parent $NewName))
if ((Split-Path -Leaf $source) -eq $NewName) {
    Write-Host "The project is already at $source"
    exit 0
}
if ((Split-Path -Leaf $source) -ne 'gestion_equipos') { throw 'Unexpected source folder.' }
if ((Split-Path -Parent $target) -ne $parent) { throw 'Destination must stay in the same parent directory.' }
if (Test-Path -LiteralPath $target) { throw "Destination already exists: $target" }
Set-Location -LiteralPath $parent
try {
    Move-Item -LiteralPath $source -Destination $target -ErrorAction Stop
    Write-Host "Project moved to $target. Open this folder in your editor."
} catch {
    throw "Close the editor, development servers, terminals and workers using this folder, then run this script from its parent folder. $($_.Exception.Message)"
}
