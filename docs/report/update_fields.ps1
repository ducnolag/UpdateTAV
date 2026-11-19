# Mở file báo cáo bằng Word, cập nhật mục lục và các danh mục, lưu lại và xuất thêm bản PDF để xem nhanh.
# Chạy: powershell -File docs\report\update_fields.ps1
$docx = Join-Path $PSScriptRoot '..\BaoCao-LapTrinhWeb.docx' | Resolve-Path
$pdf  = [System.IO.Path]::ChangeExtension($docx.Path, '.pdf')

$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0
try {
    $doc = $word.Documents.Open($docx.Path)
    foreach ($toc in $doc.TablesOfContents) { $toc.Update() }
    foreach ($tof in $doc.TablesOfFigures)  { $tof.Update() }
    $doc.Fields.Update() | Out-Null
    foreach ($toc in $doc.TablesOfContents) { $toc.Update() }
    foreach ($tof in $doc.TablesOfFigures)  { $tof.Update() }
    $pages = $doc.ComputeStatistics(2)
    $doc.Save()
    $doc.SaveAs([ref]$pdf, [ref]17)
    $doc.Close()
    Write-Output "Da cap nhat muc luc. So trang: $pages"
} finally {
    $word.Quit()
}
