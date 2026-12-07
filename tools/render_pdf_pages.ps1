# Render PDF pages to PNG via Windows.Data.Pdf
param(
  [Parameter(Mandatory = $true)][string]$PdfPath,
  [Parameter(Mandatory = $true)][string]$OutDir,
  [int]$MaxPages = 20,
  [int]$StartPage = 1,
  [int]$EndPage = 0,
  [int]$Width = 0,
  [int]$Height = 0
)

Add-Type -AssemblyName System.Runtime.WindowsRuntime | Out-Null

$asTaskGeneric = ([System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
  $_.Name -eq 'AsTask' -and $_.GetParameters().Count -eq 1 -and $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncOperation`1'
})[0]

Function Await($WinRtTask, $ResultType) {
  $asTask = $asTaskGeneric.MakeGenericMethod($ResultType)
  $netTask = $asTask.Invoke($null, @($WinRtTask))
  $netTask.Wait(-1) | Out-Null
  $netTask.Result
}

Function AwaitAction($WinRtAction) {
  $asTask = ([System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
    $_.Name -eq 'AsTask' -and $_.GetParameters().Count -eq 1 -and $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncAction'
  })[0]
  $netTask = $asTask.Invoke($null, @($WinRtAction))
  $netTask.Wait(-1) | Out-Null
}

[Windows.Data.Pdf.PdfDocument,Windows.Data.Pdf,ContentType=WindowsRuntime] | Out-Null
[Windows.Storage.StorageFile,Windows.Storage,ContentType=WindowsRuntime] | Out-Null
[Windows.Storage.Streams.InMemoryRandomAccessStream,Windows.Storage.Streams,ContentType=WindowsRuntime] | Out-Null

if (-not (Test-Path -LiteralPath $OutDir)) {
  New-Item -ItemType Directory -Path $OutDir | Out-Null
}

$fullPdf = (Resolve-Path -LiteralPath $PdfPath).Path
$file = Await ([Windows.Storage.StorageFile]::GetFileFromPathAsync($fullPdf)) ([Windows.Storage.StorageFile])
$doc = Await ([Windows.Data.Pdf.PdfDocument]::LoadFromFileAsync($file)) ([Windows.Data.Pdf.PdfDocument])
$totalPages = [int]$doc.PageCount
if ($StartPage -lt 1) { $StartPage = 1 }
$lastPage = if ($EndPage -gt 0) { [Math]::Min($EndPage, $totalPages) } else { [Math]::Min($totalPages, $MaxPages) }
if ($StartPage -gt $lastPage) { throw "StartPage $StartPage is after last page $lastPage" }
$renderOptions = $null
if ($Width -gt 0 -and $Height -gt 0) {
  $renderOptions = New-Object Windows.Data.Pdf.PdfPageRenderOptions
  $renderOptions.DestinationWidth = [uint32]$Width
  $renderOptions.DestinationHeight = [uint32]$Height
}

Add-Type -AssemblyName System.Drawing

for ($i = $StartPage - 1; $i -lt $lastPage; $i++) {
  $page = $doc.GetPage([uint32]$i)
  $stream = New-Object Windows.Storage.Streams.InMemoryRandomAccessStream
  if ($null -eq $renderOptions) {
    AwaitAction ($page.RenderToStreamAsync($stream))
  } else {
    AwaitAction ($page.RenderToStreamAsync($stream, $renderOptions))
  }
  $stream.Seek(0) | Out-Null

  $reader = [System.IO.WindowsRuntimeStreamExtensions]::AsStreamForRead($stream)
  $ms = New-Object System.IO.MemoryStream
  $reader.CopyTo($ms)
  $ms.Position = 0
  $img = [System.Drawing.Image]::FromStream($ms)
  $out = Join-Path $OutDir ("page-{0:D2}.png" -f ($i + 1))
  $img.Save($out, [System.Drawing.Imaging.ImageFormat]::Png)
  $img.Dispose()
  $ms.Dispose()
  $reader.Dispose()
  $stream.Dispose()
  $page.Dispose()
  Write-Output $out
}

$rendered = $lastPage - $StartPage + 1
Write-Output "Rendered $rendered page(s) to $OutDir"
