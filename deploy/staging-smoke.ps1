param(
    [Parameter(Mandatory = $false)]
    [ValidatePattern('^https?://')]
    [string] $BaseUrl = 'http://127.0.0.1:8000'
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Net.Http
$origin = $BaseUrl.TrimEnd('/')
$client = [System.Net.Http.HttpClient]::new([System.Net.Http.HttpClientHandler]@{ AllowAutoRedirect = $false })
$client.Timeout = [TimeSpan]::FromSeconds(15)
$requestIds = [System.Collections.Generic.HashSet[string]]::new()

function Test-Endpoint {
    param([string] $Path, [int[]] $ExpectedStatus, [string] $Name)

    $response = $client.GetAsync("$origin$Path").GetAwaiter().GetResult()
    $status = [int] $response.StatusCode
    if ($status -notin $ExpectedStatus) {
        throw "FAIL ${Name}: HTTP $status"
    }

    if (-not $response.Headers.Contains('X-Request-ID')) {
        throw "FAIL ${Name}: X-Request-ID missing"
    }
    $requestId = ($response.Headers.GetValues('X-Request-ID') | Select-Object -First 1)
    if (-not $requestIds.Add($requestId)) {
        throw "FAIL ${Name}: duplicate X-Request-ID"
    }

    foreach ($header in @('X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy', 'Permissions-Policy')) {
        if (-not $response.Headers.Contains($header)) {
            throw "FAIL ${Name}: $header missing"
        }
    }

    Write-Host "PASS ${Name}: HTTP $status"
    return $response
}

try {
    $null = Test-Endpoint -Path '/' -ExpectedStatus 200 -Name 'public home'
    $health = Test-Endpoint -Path '/health' -ExpectedStatus 200 -Name 'health endpoint'
    $healthBody = $health.Content.ReadAsStringAsync().GetAwaiter().GetResult() | ConvertFrom-Json
    if ($healthBody.status -ne 'ok' -or $healthBody.database -ne 'ok') {
        throw 'FAIL health endpoint: database is not OK'
    }
    $null = Test-Endpoint -Path '/login' -ExpectedStatus 200 -Name 'login page'
    $admin = Test-Endpoint -Path '/admin' -ExpectedStatus 302,303 -Name 'guest admin protection'
    if (-not $admin.Headers.Location -or $admin.Headers.Location.ToString() -notmatch '/login') {
        throw 'FAIL guest admin protection: redirect does not target login'
    }
    Write-Output 'Staging smoke checks passed. No data-changing request was sent.'
}
finally {
    $client.Dispose()
}
