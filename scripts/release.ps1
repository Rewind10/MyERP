<#
.SYNOPSIS
    Rilascio di MyERP: API o front-end nel rispettivo branch di rilascio (ADR 0016).

.DESCRIPTION
    Pubblica una parte del progetto nel branch orfano che contiene solo i file pronti per
    la produzione, così sul server non servono né Composer né Node:
      - api: codice di api/ con le sole dipendenze di produzione (vendor) → branch release-api
      - web: build di web/ (dist) → branch release-web

    Passi:
      1. verifiche su Git: nessuna modifica in sospeso, branch main allineato a origin/main,
         tag della versione non ancora esistente;
      2. controlli nei container Docker (test, analisi, stile), saltabili con -SkipChecks;
      3. build della parte nella cartella di lavoro collegata al branch di rilascio
         (worktree ..\MyERP-release-<parte>, creata al primo rilascio);
      4. commit "release(<parte>): <versione>", tag <parte>-v<versione> e push.

    La versione è quella già registrata nel progetto: api/config/myerp.php per le API,
    web/package.json per il front-end. Va aggiornata (con CHANGELOG e documentazione) e
    committata su main prima di lanciare lo script.

    Requisiti: Git, Docker Desktop avviato, PowerShell 5.1 o successivo.

.PARAMETER Part
    Parte da rilasciare: api oppure web.

.PARAMETER SkipChecks
    Salta i controlli (da usare solo se appena eseguiti a mano).

.EXAMPLE
    .\scripts\release.ps1 -Part api

.EXAMPLE
    .\scripts\release.ps1 -Part web
#>
param(
    [Parameter(Mandatory = $true)]
    [ValidateSet('api', 'web')]
    [string]$Part,

    [switch]$SkipChecks
)

$ErrorActionPreference = 'Stop'

# Radice del repository (cartella superiore a scripts/) e cartella di lavoro del rilascio.
$root = Split-Path -Parent $PSScriptRoot
$branch = "release-$Part"
$worktree = Join-Path (Split-Path -Parent $root) "MyERP-$branch"
Set-Location $root

<#
    Esegue un comando esterno e si ferma se termina con un errore.
#>
function Invoke-Step {
    param([string]$Description, [scriptblock]$Action)

    Write-Host "==> $Description" -ForegroundColor Cyan
    $global:LASTEXITCODE = 0
    & $Action
    if ($LASTEXITCODE -ne 0) {
        throw "Passo non riuscito: $Description (codice $LASTEXITCODE)"
    }
}

<#
    Copia una cartella nella cartella di lavoro del rilascio con robocopy /MIR: i file tolti
    dalla sorgente vengono tolti anche dal rilascio. Il file .git della cartella di lavoro e
    le esclusioni indicate non vengono né copiati né cancellati.
    robocopy restituisce codici da 0 a 7 quando riesce, 8 o più in caso di errore.
#>
function Copy-Mirror {
    param([string]$Source, [string[]]$ExcludeDirs = @(), [string[]]$ExcludeFiles = @())

    $arguments = @($Source, $worktree, '/MIR', '/NFL', '/NDL', '/NJH', '/NJS', '/NP',
        '/XD', '.git') + $ExcludeDirs + @('/XF', '.git') + $ExcludeFiles
    & robocopy @arguments | Out-Null
    if ($LASTEXITCODE -ge 8) {
        throw "Copia dei file non riuscita (robocopy $LASTEXITCODE)"
    }
    $global:LASTEXITCODE = 0
}

# --- 1. Verifiche su Git e versione ------------------------------------------------------

if (git status --porcelain) {
    throw 'Ci sono modifiche non committate: committarle prima del rilascio.'
}
if ((git rev-parse --abbrev-ref HEAD) -ne 'main') {
    throw 'Il rilascio si esegue dal branch main.'
}
Invoke-Step 'Aggiornamento dei riferimenti remoti' { git fetch origin --tags }
if ((git rev-parse main) -ne (git rev-parse origin/main)) {
    throw 'Il branch main non è allineato a origin/main: eseguire push o pull.'
}

if ($Part -eq 'api') {
    $match = Select-String -Path 'api/config/myerp.php' -Pattern "'version' => '([^']+)'"
    $version = $match.Matches[0].Groups[1].Value
} else {
    $version = (Get-Content 'web/package.json' -Raw | ConvertFrom-Json).version
}
$tag = "$Part-v$version"
if (git tag --list $tag) {
    throw "Il tag $tag esiste già: aggiornare la versione prima del rilascio."
}
Write-Host "Rilascio di $Part $version (tag $tag)" -ForegroundColor Green

# --- 2. Controlli -------------------------------------------------------------------------

if (-not $SkipChecks) {
    if ($Part -eq 'api') {
        Invoke-Step 'Test (Pest)' { docker compose run --rm php composer test }
        Invoke-Step 'Analisi statica (Larastan)' { docker compose run --rm --no-deps php composer analyse }
        Invoke-Step 'Stile (Pint)' { docker compose run --rm --no-deps php composer lint }
    } else {
        Invoke-Step 'Controllo dei tipi' { docker compose run --rm --no-deps node npm run type-check }
        Invoke-Step 'Lint (Oxlint ed ESLint, senza correzioni)' {
            docker compose run --rm --no-deps node sh -c 'npx oxlint . && npx eslint .'
        }
        Invoke-Step 'Test (Vitest)' { docker compose run --rm --no-deps node npm run test:unit -- --run }
    }
}

# --- 3. Cartella di lavoro del branch di rilascio -----------------------------------------

if (-not (Test-Path $worktree)) {
    git ls-remote --exit-code --heads origin $branch | Out-Null
    if ($LASTEXITCODE -eq 0) {
        Invoke-Step "Collegamento al branch $branch esistente" { git worktree add $worktree $branch }
    } else {
        Invoke-Step "Creazione del branch orfano $branch" { git worktree add --orphan -b $branch $worktree }
    }
} else {
    git ls-remote --exit-code --heads origin $branch | Out-Null
    if ($LASTEXITCODE -eq 0) {
        Invoke-Step "Aggiornamento del branch $branch" { git -C $worktree pull --ff-only origin $branch }
    }
}

# --- 4. Build -----------------------------------------------------------------------------

if ($Part -eq 'api') {
    Write-Host '==> Copia del codice delle API' -ForegroundColor Cyan
    Copy-Mirror -Source (Join-Path $root 'api') `
        -ExcludeDirs @('vendor', 'tests', 'node_modules', '.phpunit.cache', '.idea', '.vscode') `
        -ExcludeFiles @('.env', '.env.backup', '.env.production', 'phpunit.xml', '.phpunit.result.cache', '*.log')
    Copy-Item (Join-Path $PSScriptRoot 'release/api.gitignore') (Join-Path $worktree '.gitignore') -Force
    # Elenchi di pacchetti e servizi generati in sviluppo (con i pacchetti di sviluppo):
    # vengono ricreati da Composer qui sotto e, sul server, da Laravel al primo avvio.
    Get-ChildItem (Join-Path $worktree 'bootstrap/cache') -Filter '*.php' | Remove-Item -Force

    Invoke-Step 'Dipendenze di produzione (composer install --no-dev)' {
        docker compose run --rm --no-deps -v "${worktree}:/release" -w /release php `
            composer install --no-dev --optimize-autoloader --no-interaction --no-progress
    }
} else {
    Invoke-Step 'Build del front-end (web/.env.production)' { docker compose run --rm --no-deps node npm run build-only }
    Write-Host '==> Copia della build' -ForegroundColor Cyan
    Copy-Mirror -Source (Join-Path $root 'web/dist')
}

# --- 5. Commit, tag e push ----------------------------------------------------------------

Invoke-Step 'Commit del rilascio' {
    git -C $worktree add -A
    git -C $worktree commit -m "release(${Part}): $version"
}
Invoke-Step "Tag $tag" { git -C $worktree tag -a $tag -m "MyERP $Part $version" }
Invoke-Step 'Push del branch e del tag' {
    git -C $worktree push -u origin $branch
    git -C $worktree push origin $tag
}

Write-Host ''
Write-Host "Rilascio $tag pubblicato." -ForegroundColor Green
Write-Host 'Sul server (guida completa in docs/deploy.md):'
if ($Part -eq 'api') {
    Write-Host '  cd ~/myerp-api.appsphere.it && git pull'
    Write-Host '  php artisan migrate --force && php artisan config:cache && php artisan route:cache'
} else {
    Write-Host '  cd ~/myerp.appsphere.it && git pull'
}
