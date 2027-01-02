param(
    [string]$BaseUrl = 'https://localhost:8443',
    [string]$CertificatePath = '',
    [ValidateRange(1, 10000)]
    [int]$Requests = 100,
    [ValidateRange(1, 100)]
    [int]$Concurrency = 10
)

$ErrorActionPreference = 'Stop'
$BaseUrl = $BaseUrl.TrimEnd('/')
$paths = @('/', '/health/live', '/health/ready')
$stopwatch = [System.Diagnostics.Stopwatch]::StartNew()
$latencies = [System.Collections.Generic.List[double]]::new()
$statuses = @{}

for ($batch = 0; $batch -lt $Requests; $batch += $Concurrency) {
    $jobs = @()

    for ($offset = 0; $offset -lt $Concurrency -and $batch + $offset -lt $Requests; $offset++) {
        $path = $paths[($batch + $offset) % $paths.Count]
        $url = $BaseUrl + $path
        $jobs += Start-Job -ScriptBlock {
            param($Url, $CertificatePath)

            $requestStopwatch = [System.Diagnostics.Stopwatch]::StartNew()
            $status = 0
            try {
                if ($CertificatePath) {
                    $httpCode = & curl.exe --cacert $CertificatePath --silent --show-error --output NUL --write-out '%{http_code}' --max-time 30 $Url
                    if ($LASTEXITCODE -eq 0) {
                        $status = [int] $httpCode
                    }
                } else {
                    $response = Invoke-WebRequest -Uri $Url -UseBasicParsing -TimeoutSec 30
                    $status = [int] $response.StatusCode
                }
            } catch {
                if ($_.Exception.Response -ne $null) {
                    $status = [int] $_.Exception.Response.StatusCode
                }
            } finally {
                $requestStopwatch.Stop()
            }

            [PSCustomObject]@{
                Status = $status
                LatencyMs = $requestStopwatch.Elapsed.TotalMilliseconds
            }
        } -ArgumentList $url, $CertificatePath
    }

    foreach ($result in (Receive-Job -Job $jobs -Wait -AutoRemoveJob)) {
        $latencies.Add([double] $result.LatencyMs)
        $statusKey = [string] $result.Status
        if ($statuses.ContainsKey($statusKey)) {
            $statuses[$statusKey] = [int] $statuses[$statusKey] + 1
        } else {
            $statuses[$statusKey] = 1
        }
    }
}

$stopwatch.Stop()
$sorted = @($latencies | Sort-Object)
$p95Index = [Math]::Max(0, [Math]::Ceiling($sorted.Count * 0.95) - 1)

Write-Output "Base URL: $BaseUrl"
Write-Output "Requests: $Requests"
Write-Output "Concurrency: $Concurrency"
Write-Output "Elapsed ms: $([Math]::Round($stopwatch.Elapsed.TotalMilliseconds, 2))"
Write-Output "Average ms: $([Math]::Round(($sorted | Measure-Object -Average).Average, 2))"
Write-Output "P95 ms: $([Math]::Round($sorted[$p95Index], 2))"
Write-Output "Statuses: $(($statuses.GetEnumerator() | Sort-Object Name | ForEach-Object { "$($_.Name)=$($_.Value)" }) -join ', ')"
