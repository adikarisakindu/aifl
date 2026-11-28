$ErrorActionPreference = 'Stop'
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    throw 'Docker is required. Install Docker Desktop and retry.'
}
Copy-Item .env.example .env -Force
docker compose config --quiet
Write-Output 'Compose configuration is valid.'
docker compose ps
