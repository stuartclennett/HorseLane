[CmdletBinding()]
param([Parameter(Mandatory)][string]$Baseline,[Parameter(Mandatory)][string]$Archive,[Parameter(Mandatory)][string]$Report)
$ErrorActionPreference='Stop'
$baselineRoot=[IO.Path]::GetFullPath($Baseline)
$archivePath=[IO.Path]::GetFullPath($Archive)
$reportPath=[IO.Path]::GetFullPath($Report)
if($reportPath -eq $archivePath -or $reportPath -eq $baselineRoot -or $reportPath.StartsWith($baselineRoot+[IO.Path]::DirectorySeparatorChar,[StringComparison]::OrdinalIgnoreCase)){throw 'Integrity report must be outside the preserved baseline.'}
Add-Type -AssemblyName System.IO.Compression.FileSystem
$zip=[IO.Compression.ZipFile]::OpenRead($archivePath)
$failures=[Collections.Generic.List[string]]::new();$checked=0
try{
 foreach($entry in $zip.Entries){
  if(!$entry.Name){continue}
  $file=[IO.Path]::GetFullPath((Join-Path $baselineRoot $entry.FullName))
  if(!$file.StartsWith($baselineRoot+[IO.Path]::DirectorySeparatorChar,[StringComparison]::OrdinalIgnoreCase)){throw 'Unsafe baseline archive path.'}
  $checked++
  if(!(Test-Path -LiteralPath $file -PathType Leaf)){$failures.Add($entry.FullName);continue}
  $stream=$entry.Open();$algorithm=[Security.Cryptography.SHA256]::Create()
  try{$expected=[Convert]::ToHexString($algorithm.ComputeHash($stream)).ToLowerInvariant()}finally{$algorithm.Dispose();$stream.Dispose()}
  if((Get-FileHash -LiteralPath $file -Algorithm SHA256).Hash.ToLowerInvariant() -ne $expected){$failures.Add($entry.FullName)}
 }
}finally{$zip.Dispose()}
$result=[ordered]@{success=$failures.Count -eq 0;checkedFiles=$checked;archiveBytes=(Get-Item -LiteralPath $archivePath).Length;archiveSha256=(Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash.ToLowerInvariant();failures=@($failures);verifiedAt=[DateTime]::UtcNow.ToString('o');method='Read-only archive and catalogue byte comparison. Additional owner review files are preserved.'}
$result | ConvertTo-Json -Depth 6 | Set-Content -LiteralPath $reportPath
if(!$result.success){throw 'Preserved baseline differs from its archive.'}
Write-Output "Baseline preserved: $checked original files match the read-only archive."
