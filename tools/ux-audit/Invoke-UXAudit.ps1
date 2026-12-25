[CmdletBinding()]
param(
 [ValidateSet('All','Seed','Inventory','Capture','Catalogue','Compare','Verify','Functional','Shared','Business')][string]$Mode='All',
 [string]$Output,
 [ValidatePattern('^M\d+(?:\.\d+)?[A-Z]?$')][string]$Milestone,
 [ValidateSet('my','app','book','admin')][string]$Portal,
 [string]$Area,[string]$Screen,
 [ValidateSet('desktop','tablet','mobile','small')][string]$Viewport,
 [switch]$FailedOnly,[switch]$ThemeOnly,[switch]$Focused,[string]$Baseline,[string]$Reviews,[switch]$NoZip
)
$ErrorActionPreference='Stop'
$repo=[IO.Path]::GetFullPath((Join-Path $PSScriptRoot '../..'))
if(!$Output){$Output=Join-Path $repo ('UX-Reviews/review-'+(Get-Date -Format 'yyyy-MM-dd-HHmmss'))}
$Output=[IO.Path]::GetFullPath($Output)
if($Output -eq $repo -or ($Output.StartsWith($repo+[IO.Path]::DirectorySeparatorChar,[StringComparison]::OrdinalIgnoreCase) -and !$Output.StartsWith((Join-Path $repo 'UX-Reviews')+[IO.Path]::DirectorySeparatorChar,[StringComparison]::OrdinalIgnoreCase))){throw 'Use an ignored UX-Reviews child or an adjacent non-public output directory.'}
if(Test-Path -LiteralPath (Join-Path $Output 'accepted-baseline.json')){throw 'Accepted baseline is immutable. Select a fresh output directory.'}
if($Mode -eq 'Compare' -and !$Baseline){throw 'Compare requires an explicitly selected -Baseline directory.'}
$started=Get-Date;$previousLocation=Get-Location;$oldXdebug=$env:XDEBUG_MODE;$env:XDEBUG_MODE='off'
function Invoke-Checked([string]$Exe,[string[]]$Arguments){& $Exe @Arguments;if($LASTEXITCODE -ne 0){throw "$Exe exited with code $LASTEXITCODE"}}
try{
 Set-Location -LiteralPath $repo
 if($Mode -eq 'Verify'){Invoke-Checked 'node' @('tools/ux-audit/verify.mjs',"--output=$Output");return}
 $arguments=@('tools/ux-audit/run.mjs',"--output=$Output")
 if($Milestone){$arguments+="--milestone=$Milestone"}
 foreach($pair in @(@('portal',$Portal),@('area',$Area),@('screen',$Screen),@('viewport',$Viewport),@('baseline',$Baseline),@('reviews',$Reviews))){if($pair[1]){$arguments+="--$($pair[0])=$($pair[1])"}}
 if($FailedOnly){$arguments+='--failed-only'}
 if($ThemeOnly){$arguments+='--theme-only'}
 if($Focused){$arguments+='--focused'}
 if($Mode -eq 'Inventory'){$arguments+='--inventory';Invoke-Checked 'node' $arguments}
 elseif($Mode -in @('Catalogue','Compare')){$arguments+='--catalogue';Invoke-Checked 'node' $arguments}
 else{
  $private=if($env:HORSELANE_AUDIT_PRIVATE){$env:HORSELANE_AUDIT_PRIVATE}else{Join-Path $env:LOCALAPPDATA 'HorseLane/runtime/ux-audit'}
  New-Item -ItemType Directory -Path $private -Force | Out-Null
  $lock=[IO.File]::Open((Join-Path $private 'runner.lock'),[IO.FileMode]::OpenOrCreate,[IO.FileAccess]::ReadWrite,[IO.FileShare]::None)
  try{
   Invoke-Checked 'php' @('tools/ux-audit/fixture.php','seed')
   if($Mode -eq 'Seed'){return}
   Invoke-Checked 'php' @('tools/ux-audit/fixture.php','activate')
   if($Mode -eq 'Business'){Invoke-Checked 'node' @('tools/ux-audit/verify-business.mjs',"--output=$Output")}
   elseif($Mode -eq 'Shared'){Invoke-Checked 'node' @('tools/ux-audit/verify-shared.mjs',"--output=$Output")}
   elseif($Mode -eq 'Functional'){Invoke-Checked 'node' @('tools/ux-audit/verify-functional.mjs',"--output=$Output")}
   else{Invoke-Checked 'node' $arguments}
  }finally{
   try{
    if(Test-Path -LiteralPath (Join-Path $private 'routing-state.private.json')){Invoke-Checked 'php' @('tools/ux-audit/fixture.php','restore')}
    if(Test-Path -LiteralPath (Join-Path $private 'fixtures.private.json')){Invoke-Checked 'php' @('tools/ux-audit/fixture.php','park')}
   }finally{$lock.Dispose()}
  }
 }
 if($Mode -eq 'All'){Invoke-Checked 'node' @('tools/ux-audit/verify.mjs',"--output=$Output")}
 if(!$NoZip -and $Mode -notin @('Shared','Business')){
  # A failed recapture must not leave an older, now uncatalogued PNG in the review ZIP.
  # Preserve those earlier attempts beside the package rather than deleting them.
  $manifestFile=Join-Path $Output 'manifest.json'
  if(Test-Path -LiteralPath $manifestFile){
   $captureManifest=Get-Content -LiteralPath $manifestFile -Raw | ConvertFrom-Json
   $used=[Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
   foreach($capture in $captureManifest.captures){foreach($file in $capture.files){[void]$used.Add($file.path)};if($capture.thumbnail){[void]$used.Add($capture.thumbnail)};foreach($property in @('before','diff')){if($capture.comparison.$property){[void]$used.Add($capture.comparison.$property)}}}
   $history=[IO.Path]::GetFullPath($Output+'-prior-captures')
   foreach($folder in @('screens','thumbs','comparison')){$captureFolder=Join-Path $Output $folder;if(!(Test-Path -LiteralPath $captureFolder)){continue};foreach($file in Get-ChildItem -LiteralPath $captureFolder -Recurse -File){
    $source=[IO.Path]::GetFullPath($file.FullName);$relative=[IO.Path]::GetRelativePath($Output,$source).Replace('\','/');if($used.Contains($relative)){continue}
    $destination=[IO.Path]::GetFullPath((Join-Path $history $relative));if(!$source.StartsWith($Output+[IO.Path]::DirectorySeparatorChar,[StringComparison]::OrdinalIgnoreCase)-or !$destination.StartsWith($history+[IO.Path]::DirectorySeparatorChar,[StringComparison]::OrdinalIgnoreCase)){throw 'Capture archive path escaped its intended directory.'}
    New-Item -ItemType Directory -Path ([IO.Path]::GetDirectoryName($destination)) -Force | Out-Null
    if(Test-Path -LiteralPath $destination){throw 'Earlier attempt already archived; preserve both and choose a fresh candidate.'}
    Move-Item -LiteralPath $source -Destination $destination
   }}
  }
  Add-Type -AssemblyName System.IO.Compression.FileSystem
  $zip=$Output+'.zip';if(Test-Path -LiteralPath $zip){$zip=$Output+'-refresh-'+(Get-Date -Format 'yyyyMMdd-HHmmss')+'.zip'}
  [IO.Compression.ZipFile]::CreateFromDirectory($Output,$zip,[IO.Compression.CompressionLevel]::Fastest,$false)
  Write-Output "Review ZIP: $zip"
 }
 if($Mode -eq 'Business'){Write-Output "Business UX verification: $(Join-Path $Output 'business-verification.json')"}
 elseif($Mode -eq 'Shared'){Write-Output "Shared UX verification: $(Join-Path $Output 'shared-verification.json')"}
 elseif($Mode -eq 'Functional'){Write-Output "Functional verification: $(Join-Path $Output 'functional-verification.json')"}
 else{Write-Output "Catalogue: $(Join-Path $Output 'index.html')"}
 Write-Output "Elapsed: $([Math]::Round(((Get-Date)-$started).TotalMinutes,1)) minutes"
}finally{Set-Location $previousLocation;$env:XDEBUG_MODE=$oldXdebug}
