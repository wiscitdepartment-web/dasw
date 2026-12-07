# OCR PNG pages with Windows.Media.Ocr into one text file
param(
  [Parameter(Mandatory = $true)][string]$PagesDir,
  [Parameter(Mandatory = $true)][string]$OutTxt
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

[Windows.Media.Ocr.OcrEngine,Windows.Foundation,ContentType=WindowsRuntime] | Out-Null
[Windows.Graphics.Imaging.BitmapDecoder,Windows.Foundation,ContentType=WindowsRuntime] | Out-Null
[Windows.Storage.StorageFile,Windows.Storage,ContentType=WindowsRuntime] | Out-Null

$engine = [Windows.Media.Ocr.OcrEngine]::TryCreateFromUserProfileLanguages()
if ($null -eq $engine) {
  $engine = [Windows.Media.Ocr.OcrEngine]::TryCreateFromLanguage((New-Object Windows.Globalization.Language 'en-US'))
}
if ($null -eq $engine) {
  throw 'No OCR engine available'
}

$sb = New-Object System.Text.StringBuilder
$pages = Get-ChildItem -LiteralPath $PagesDir -Filter 'page-*.png' | Sort-Object Name
foreach ($p in $pages) {
  Write-Host "OCR $($p.Name)..."
  $file = Await ([Windows.Storage.StorageFile]::GetFileFromPathAsync($p.FullName)) ([Windows.Storage.StorageFile])
  $stream = Await ($file.OpenAsync([Windows.Storage.FileAccessMode]::Read)) ([Windows.Storage.Streams.IRandomAccessStream])
  $decoder = Await ([Windows.Graphics.Imaging.BitmapDecoder]::CreateAsync($stream)) ([Windows.Graphics.Imaging.BitmapDecoder])
  $bitmap = Await ($decoder.GetSoftwareBitmapAsync()) ([Windows.Graphics.Imaging.SoftwareBitmap])
  $result = Await ($engine.RecognizeAsync($bitmap)) ([Windows.Media.Ocr.OcrResult])
  [void]$sb.AppendLine("--- PAGE $($p.BaseName) ---")
  [void]$sb.AppendLine($result.Text)
  [void]$sb.AppendLine()
  $bitmap.Dispose()
  $stream.Dispose()
}

[System.IO.File]::WriteAllText($OutTxt, $sb.ToString(), [System.Text.UTF8Encoding]::new($false))
Write-Host "Wrote $OutTxt ($($sb.Length) chars from $($pages.Count) pages)"
