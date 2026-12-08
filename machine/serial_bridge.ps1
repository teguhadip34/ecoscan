[CmdletBinding()]
param(
    # Set this to the ESP32-S3 COM port shown in Arduino IDE > Tools > Port.
    [string]$PortName = 'COM12',
    [int]$BaudRate = 9600,
    [int]$PollMilliseconds = 300,
    [switch]$SendLatest
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$statePath = Join-Path $projectRoot 'storage\app\arduino-latest.json'
$serialPort = [System.IO.Ports.SerialPort]::new(
    $PortName,
    $BaudRate,
    [System.IO.Ports.Parity]::None,
    8,
    [System.IO.Ports.StopBits]::One
)
$serialPort.NewLine = "`n"
$serialPort.WriteTimeout = 2000

try {
    $lastStateKey = $null
    $lastErrorMessage = $null
    $serialBuffer = ''
    if ((Test-Path -LiteralPath $statePath) -and -not $SendLatest) {
        try {
            $lastStateKey = "$( [System.IO.File]::GetLastWriteTimeUtc($statePath).Ticks ):$( [System.IO.File]::ReadAllText($statePath) )"
        } catch {
            Write-Warning 'File awal sedang diperbarui. Akan dicoba kembali.'
        }
    }

    $serialPort.Open()
    Start-Sleep -Seconds 2
    Write-Host "Arduino terhubung di $PortName ($BaudRate baud). Menunggu hasil scan..."
    Write-Host "File hasil scan: $statePath"

    if ($null -ne $lastStateKey) {
        Write-Host 'File lama dilewati. Lakukan scan baru atau jalankan dengan -SendLatest untuk mengirim hasil terakhir.'
    } elseif (-not (Test-Path -LiteralPath $statePath)) {
        Write-Host 'File JSON belum tersedia. Menunggu hasil scan dari Laravel...'
    }

    while ($true) {
        if (Test-Path -LiteralPath $statePath) {
            try {
                $json = [System.IO.File]::ReadAllText($statePath)
                $stateKey = "$( [System.IO.File]::GetLastWriteTimeUtc($statePath).Ticks ):$json"

                if ($stateKey -ne $lastStateKey) {
                    $state = $json | ConvertFrom-Json
                    $scanId = [long]$state.scan_id
                    $category = [string]$state.category

                    if ($scanId -le 0 -or $category -notin @('Organik', 'Anorganik', 'Residu', 'B3')) {
                        throw 'JSON tidak valid: scan_id atau category tidak dikenali.'
                    }

                    $serialPort.WriteLine($category.ToUpperInvariant())
                    $lastStateKey = $stateKey
                    Write-Host "Scan #$scanId -> $category (dikirim)"
                }
                $lastErrorMessage = $null
            } catch {
                if ($_.Exception.Message -ne $lastErrorMessage) {
                    $lastErrorMessage = $_.Exception.Message
                    Write-Warning "Gagal membaca atau mengirim hasil scan: $lastErrorMessage"
                }
            }
        }

        if ($serialPort.BytesToRead -gt 0) {
            $serialBuffer += $serialPort.ReadExisting()
            while ($serialBuffer.Contains("`n")) {
                $lineEnd = $serialBuffer.IndexOf("`n")
                $line = $serialBuffer.Substring(0, $lineEnd).Trim()
                $serialBuffer = $serialBuffer.Substring($lineEnd + 1)
                if ($line) {
                    Write-Host "ESP32: $line"
                }
            }
        }

        Start-Sleep -Milliseconds $PollMilliseconds
    }
} finally {
    if ($serialPort.IsOpen) {
        $serialPort.Close()
    }

    $serialPort.Dispose()
}
