#requires -Version 5.1
<#
.SYNOPSIS
    Read-only functional + asset regression harness for the AIFL stack.

.DESCRIPTION
    Verifies the route contract of the running application WITHOUT mutating any
    data. It logs in per role (session + CSRF only), then asserts the expected
    status code and a content landmark for each route.

    Expected statuses come from the actual implementation, not from an
    "everything returns 200" assumption:
      200  rendered page
      303  redirect (guest hitting a protected route, successful login)
      403  explicit role denial that renders a layout
      404  unknown path, or a role guard that falls through to the final 404
      503  /healthz when the database is unreachable (not exercised here)

    Deliberately NOT covered (they mutate data and must run against an isolated
    test database, see Stage 3):
      project publish / proposal accept / assignment transitions / payments /
      reviews / disputes / gig orders / account and catalog toggles.

.PARAMETER BaseUrl
    Root URL of the running app. Default: http://localhost:8080

.EXAMPLE
    .\scripts\visual-qa.ps1

.NOTES
    Exit code 0 = all checks passed. Exit code 1 = at least one failure.
#>
[CmdletBinding()]
param(
    [string] $BaseUrl = 'http://localhost:8080'
)

$ErrorActionPreference = 'Stop'
$script:Failures = @()
$script:Checks = 0

function Invoke-Http {
    param(
        [Parameter(Mandatory)] $Session,
        [string] $Method = 'GET',
        [Parameter(Mandatory)] [string] $Url,
        $Body,
        [switch] $Follow
    )

    $result = [pscustomobject]@{ Status = 0; Body = ''; Location = ''; TransportError = $null }
    $params = @{
        Uri                = $Url
        Method             = $Method
        UseBasicParsing    = $true
        TimeoutSec         = 25
        WebSession         = $Session
        MaximumRedirection = 0
    }
    if ($Follow) { $params.Remove('MaximumRedirection') }
    if ($null -ne $Body) { $params.Body = $Body }

    try {
        $response = Invoke-WebRequest @params
        $result.Status = [int] $response.StatusCode
        $result.Body = [string] $response.Content
        if ($response.Headers['Location']) { $result.Location = [string] $response.Headers['Location'] }
    }
    catch {
        $response = $_.Exception.Response
        if ($null -eq $response) {
            $result.TransportError = $_.Exception.Message
            return $result
        }
        $result.Status = [int] $response.StatusCode
        if ($response.Headers['Location']) { $result.Location = [string] $response.Headers['Location'] }

        # PowerShell 5.1 usually consumes the error body into ErrorDetails before
        # the stream is inspected, so try that first and fall back to the stream.
        if ($_.ErrorDetails -and $_.ErrorDetails.Message) {
            $result.Body = [string] $_.ErrorDetails.Message
        }
        else {
            try {
                $stream = $response.GetResponseStream()
                if ($null -ne $stream) {
                    $reader = New-Object System.IO.StreamReader($stream)
                    $result.Body = $reader.ReadToEnd()
                    $reader.Dispose()
                }
            }
            catch { }
        }
    }

    return $result
}

function New-RoleSession {
    param(
        [Parameter(Mandatory)] [string] $Email,
        [Parameter(Mandatory)] [string] $Password
    )

    $session = New-Object Microsoft.PowerShell.Commands.WebRequestSession
    $login = Invoke-Http -Session $session -Url "$BaseUrl/login"
    if ($login.Status -ne 200) { throw "GET /login expected 200, got $($login.Status)" }

    $token = [regex]::Match($login.Body, 'name="csrf"\s+value="([^"]+)"')
    if (-not $token.Success) { throw 'CSRF token not found on /login' }

    $body = @{
        csrf     = $token.Groups[1].Value
        email    = $Email
        password = $Password
    }

    # A successful login answers 303 -> /dashboard. Windows PowerShell does not
    # always follow a 303 on a POST, so accept it and then prove the session by
    # requesting a protected page with the same cookie container.
    $post = Invoke-Http -Session $session -Method POST -Url "$BaseUrl/login" -Body $body
    if ($post.Status -notin 200, 303) {
        throw "POST /login expected 200/303, got $($post.Status)"
    }

    $probe = Invoke-Http -Session $session -Url "$BaseUrl/dashboard"
    if ($probe.Status -ne 200) {
        throw "Login as $Email did not establish a session (GET /dashboard returned $($probe.Status))"
    }

    return $session
}

function Assert-Case {
    param(
        [string] $Name,
        [string] $Role,
        $Session,
        [string] $Path,
        [int] $ExpectedStatus,
        [string] $Contains,
        [string] $LocationContains
    )

    $script:Checks++
    $url = $BaseUrl + $Path
    $response = Invoke-Http -Session $Session -Url $url

    $problems = @()
    if ($response.TransportError) {
        $problems += "transport: $($response.TransportError)"
    }
    if ($response.Status -ne $ExpectedStatus) {
        $problems += "status $($response.Status), expected $ExpectedStatus"
    }
    if ($Contains -and $response.Body -notlike "*$Contains*") {
        $problems += "missing landmark '$Contains'"
    }
    if ($LocationContains) {
        $location = $response.Location
        if (-not $location) {
            $problems += "no Location header (expected '*$LocationContains*')"
        }
        elseif ($location -notlike "*$LocationContains*") {
            $problems += "Location '$location', expected '*$LocationContains*'"
        }
    }
    if ($response.Status -eq 200 -and $response.Body -match 'Fatal error|Parse error|Uncaught|Warning:|Notice:|Deprecated:') {
        $problems += 'PHP diagnostic text in response body'
    }

    if ($problems.Count -eq 0) {
        Write-Output ("  PASS  [{0,-10}] {1,-34} {2}" -f $Role, $Path, $ExpectedStatus)
    }
    else {
        Write-Output ("  FAIL  [{0,-10}] {1,-34} {2}" -f $Role, $Path, ($problems -join '; '))
        $script:Failures += "$Name ($Role $Path): " + ($problems -join '; ')
    }
}

Write-Output 'AIFL regression harness (read-only)'
Write-Output "Target: $BaseUrl"
Write-Output ''

Write-Output 'Signing in...'
$anon = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$client = New-RoleSession -Email 'demo.client@example.test' -Password 'DemoPass123!'
$freelancer = New-RoleSession -Email 'demo.freelancer@example.test' -Password 'DemoPass123!'
$admin = New-RoleSession -Email 'demo.admin@example.test' -Password 'DemoPass123!'
$manager = New-RoleSession -Email 'demo.manager@example.test' -Password 'DemoPass123!'
Write-Output 'Sessions established for anon, client, freelancer, admin, manager.'
Write-Output ''

# --- Guest -----------------------------------------------------------------
Assert-Case -Name 'guest-home'        -Role 'anon' -Session $anon -Path '/'          -ExpectedStatus 200 -Contains 'AI Freelance'
Assert-Case -Name 'guest-login'       -Role 'anon' -Session $anon -Path '/login'     -ExpectedStatus 200 -Contains 'name="csrf"'
Assert-Case -Name 'guest-register'    -Role 'anon' -Session $anon -Path '/register'  -ExpectedStatus 200 -Contains 'Create your account'
Assert-Case -Name 'health'            -Role 'anon' -Session $anon -Path '/healthz'   -ExpectedStatus 200 -Contains 'ok'
Assert-Case -Name 'guest-dashboard'   -Role 'anon' -Session $anon -Path '/dashboard' -ExpectedStatus 303 -LocationContains '/login'
Assert-Case -Name 'guest-projects'    -Role 'anon' -Session $anon -Path '/projects'  -ExpectedStatus 303 -LocationContains '/login'
Assert-Case -Name 'guest-unknown'     -Role 'anon' -Session $anon -Path '/no-such-page' -ExpectedStatus 303 -LocationContains '/login'

# --- CSRF contract ---------------------------------------------------------
# Submitting a valid-looking login with a forged token must not authenticate and
# must not write anything, so this stays a read-only check. The current
# implementation returns 500, not 403: verify_csrf() sets 403 and then throws,
# and the router's catch (Throwable) overwrites it with 500. The expectation below
# records the observed behaviour on purpose. If the status is ever corrected to
# 403, update this assertion deliberately instead of letting it drift.
Write-Output ''
Write-Output 'CSRF contract'

$script:Checks++
$forged = Invoke-Http -Session $anon -Method POST -Url "$BaseUrl/login" -Body @{ csrf = 'forged-token'; email = 'demo.client@example.test'; password = 'DemoPass123!' }
if ($forged.Status -eq 500 -and $forged.Body -like '*Something went wrong*') {
    Write-Output '  PASS  [csrf      ] forged token -> 500 (known issue, recorded separately)'
}
else {
    Write-Output "  FAIL  [csrf      ] forged token -> status $($forged.Status), expected 500"
    $script:Failures += "forged CSRF status $($forged.Status), expected 500"
}

$script:Checks++
$afterForged = Invoke-Http -Session $anon -Url "$BaseUrl/dashboard"
if ($afterForged.Status -eq 303) {
    Write-Output '  PASS  [csrf      ] forged token did not authenticate'
}
else {
    Write-Output "  FAIL  [csrf      ] forged token left a session (dashboard $($afterForged.Status))"
    $script:Failures += 'forged CSRF established a session'
}

# --- Client ----------------------------------------------------------------
Assert-Case -Name 'client-dashboard'  -Role 'client' -Session $client -Path '/dashboard'      -ExpectedStatus 200 -Contains 'Manage your hiring'
Assert-Case -Name 'client-projects'   -Role 'client' -Session $client -Path '/my/projects'    -ExpectedStatus 200 -Contains 'Post a new project'
Assert-Case -Name 'client-market'     -Role 'client' -Session $client -Path '/projects'       -ExpectedStatus 200 -Contains 'Browse projects'
Assert-Case -Name 'client-talent'     -Role 'client' -Session $client -Path '/freelancers'    -ExpectedStatus 200 -Contains 'View profile'
Assert-Case -Name 'client-gigs'       -Role 'client' -Session $client -Path '/gigs'           -ExpectedStatus 200 -Contains 'Search gigs'
Assert-Case -Name 'client-assign'     -Role 'client' -Session $client -Path '/my/assignments'  -ExpectedStatus 200
Assert-Case -Name 'client-payments'   -Role 'client' -Session $client -Path '/my/payments'    -ExpectedStatus 200
Assert-Case -Name 'client-orders'     -Role 'client' -Session $client -Path '/my/orders'      -ExpectedStatus 200
Assert-Case -Name 'client-profile'    -Role 'client' -Session $client -Path '/profile'        -ExpectedStatus 200 -Contains 'Save profile'
Assert-Case -Name 'client-newproj'    -Role 'client' -Session $client -Path '/projects/new'   -ExpectedStatus 200 -Contains 'Save draft'
Assert-Case -Name 'client-denied-gig' -Role 'client' -Session $client -Path '/my/gigs'        -ExpectedStatus 404
Assert-Case -Name 'client-denied-newgig' -Role 'client' -Session $client -Path '/gigs/new'    -ExpectedStatus 404
Assert-Case -Name 'client-denied-admin' -Role 'client' -Session $client -Path '/admin/accounts' -ExpectedStatus 404
Assert-Case -Name 'client-denied-report' -Role 'client' -Session $client -Path '/reports'     -ExpectedStatus 404

# --- Freelancer ------------------------------------------------------------
Assert-Case -Name 'free-dashboard'    -Role 'freelancer' -Session $freelancer -Path '/dashboard'     -ExpectedStatus 200 -Contains 'Grow your freelance business'
Assert-Case -Name 'free-gigs'         -Role 'freelancer' -Session $freelancer -Path '/my/gigs'       -ExpectedStatus 200
Assert-Case -Name 'free-newgig'       -Role 'freelancer' -Session $freelancer -Path '/gigs/new'      -ExpectedStatus 200 -Contains 'Create draft gig'
Assert-Case -Name 'free-profile'      -Role 'freelancer' -Session $freelancer -Path '/profile'       -ExpectedStatus 200 -Contains 'Save profile'
Assert-Case -Name 'free-assign'       -Role 'freelancer' -Session $freelancer -Path '/my/assignments' -ExpectedStatus 200
Assert-Case -Name 'free-denied-myprojects' -Role 'freelancer' -Session $freelancer -Path '/my/projects' -ExpectedStatus 404
Assert-Case -Name 'free-denied-newproj' -Role 'freelancer' -Session $freelancer -Path '/projects/new'   -ExpectedStatus 403 -Contains 'Only clients can post projects'
Assert-Case -Name 'free-denied-admin' -Role 'freelancer' -Session $freelancer -Path '/admin/activity'  -ExpectedStatus 404
Assert-Case -Name 'free-denied-report' -Role 'freelancer' -Session $freelancer -Path '/reports'        -ExpectedStatus 404

# --- Admin -----------------------------------------------------------------
foreach ($path in '/admin/accounts', '/admin/activity', '/admin/services', '/admin/skills', '/admin/payments', '/admin/disputes', '/admin/announcements') {
    Assert-Case -Name "admin$path" -Role 'admin' -Session $admin -Path $path -ExpectedStatus 200
}
Assert-Case -Name 'admin-reports'     -Role 'admin' -Session $admin -Path '/reports'        -ExpectedStatus 200 -Contains 'Confirmed volume'
Assert-Case -Name 'admin-activity-txt' -Role 'admin' -Session $admin -Path '/admin/activity' -ExpectedStatus 200 -Contains 'Project activity'
Assert-Case -Name 'admin-profile'     -Role 'admin' -Session $admin -Path '/profile'        -ExpectedStatus 200 -Contains 'Staff access'
Assert-Case -Name 'admin-denied-myprojects' -Role 'admin' -Session $admin -Path '/my/projects' -ExpectedStatus 404
Assert-Case -Name 'admin-denied-mygigs' -Role 'admin' -Session $admin -Path '/my/gigs'     -ExpectedStatus 404

# --- Manager ---------------------------------------------------------------
Assert-Case -Name 'mgr-dashboard'     -Role 'manager' -Session $manager -Path '/dashboard'      -ExpectedStatus 200 -Contains 'Platform performance'
Assert-Case -Name 'mgr-reports'       -Role 'manager' -Session $manager -Path '/reports'        -ExpectedStatus 200 -Contains 'Confirmed volume'
Assert-Case -Name 'mgr-denied-admin'  -Role 'manager' -Session $manager -Path '/admin/accounts' -ExpectedStatus 404

# --- Shared signed-in behaviour -------------------------------------------
Assert-Case -Name 'client-logout-get' -Role 'client' -Session $client -Path '/logout' -ExpectedStatus 404
Assert-Case -Name 'client-unknown'    -Role 'client' -Session $client -Path '/no-such-page' -ExpectedStatus 404 -Contains 'does not exist'

# --- Assets ----------------------------------------------------------------
Write-Output ''
Write-Output 'Assets'

$script:Checks++
$css = Invoke-Http -Session $anon -Url "$BaseUrl/assets/app.css"
if ($css.Status -eq 200 -and $css.Body -match '--accent-600:\s*#2447E0') {
    Write-Output '  PASS  [assets    ] /assets/app.css                   200'
}
else {
    Write-Output "  FAIL  [assets    ] /assets/app.css                   status $($css.Status) / token missing"
    $script:Failures += '/assets/app.css not served or token missing'
}

$script:Checks++
$icon = Invoke-Http -Session $anon -Url "$BaseUrl/favicon.svg"
if ($icon.Status -eq 200) {
    Write-Output '  PASS  [assets    ] /favicon.svg                       200'
}
else {
    Write-Output "  FAIL  [assets    ] /favicon.svg                       status $($icon.Status)"
    $script:Failures += "/favicon.svg status $($icon.Status)"
}

# The header brand mark is a local SVG glyph (crisp at 20px) referenced through
# asset_url(), so a missing file or a stale href would show up here.
$script:Checks++
$glyph = Invoke-Http -Session $anon -Url "$BaseUrl/assets/brand-glyph.svg"
if ($glyph.Status -eq 200 -and $glyph.Body -match '<svg') {
    Write-Output '  PASS  [assets    ] /assets/brand-glyph.svg             200'
}
else {
    Write-Output "  FAIL  [assets    ] /assets/brand-glyph.svg             status $($glyph.Status)"
    $script:Failures += "/assets/brand-glyph.svg status $($glyph.Status)"
}

# Cache-busting must reflect the file on disk (Phase 0 requirement).
$script:Checks++
$homePage = Invoke-Http -Session $anon -Url "$BaseUrl/"
$localCss = Join-Path (Split-Path -Parent $PSScriptRoot) 'public/assets/app.css'
$expectedVersion = ([DateTimeOffset]::new((Get-Item $localCss).LastWriteTimeUtc)).ToUnixTimeSeconds()
$versionMatch = [regex]::Match($homePage.Body, '/assets/app\.css\?v=(\d+)')
if ($versionMatch.Success -and $versionMatch.Groups[1].Value -eq [string]$expectedVersion) {
    Write-Output "  PASS  [assets    ] app.css cache version = $expectedVersion"
}
else {
    $actual = if ($versionMatch.Success) { $versionMatch.Groups[1].Value } else { 'absent' }
    Write-Output "  FAIL  [assets    ] app.css cache version $actual, expected $expectedVersion"
    $script:Failures += "asset version $actual expected $expectedVersion"
}

# The webfont is optional: font_face_css() only emits @font-face when the file
# exists. When absent, the rewrite rule sends the path to index.php, which
# redirects guests, so 303 (or 404) both mean "not deployed yet".
$script:Checks++
$font = Invoke-Http -Session $anon -Url "$BaseUrl/assets/fonts/inter-var.woff2"
if ($font.Status -eq 200) {
    Write-Output '  PASS  [assets    ] inter-var.woff2 deployed and served'
}
elseif ($font.Status -in 303, 404) {
    Write-Output '  PASS  [assets    ] inter-var.woff2 not deployed (fallback stack in use)'
}
else {
    Write-Output "  FAIL  [assets    ] inter-var.woff2 unexpected status $($font.Status)"
    $script:Failures += "font probe status $($font.Status)"
}

Write-Output ''
Write-Output ("Checks: {0}  Failures: {1}" -f $script:Checks, $script:Failures.Count)
if ($script:Failures.Count -gt 0) {
    Write-Output ''
    Write-Output 'Failures:'
    $script:Failures | ForEach-Object { Write-Output "  - $_" }
    exit 1
}

Write-Output 'RESULT: PASS'
exit 0