<?php

namespace App\Actions\AgentRuntime;

class BuildWindowsInstallScript
{
    /**
     * Windows PowerShell 5.1 runs it, as it comes with every Windows. Everything
     * is inside one script block, so the person's own session settings are untouched.
     */
    private const string TEMPLATE = <<<'PS1'
        # Installs kviqi, which runs your kviqi agents on this computer, and pairs
        # it with {server_url} when given a token:
        #   $env:KVIQI_TOKEN="<token>"; irm {server_url}/kviqi/install.ps1 | iex
        # More setup options, such as --vertex <project>, go in $env:KVIQI_SETUP_ARGS.
        & {
            $ErrorActionPreference = 'Stop'
            $ProgressPreference = 'SilentlyContinue'

            $server = '{server_url}'
            $releases = if ($env:KVIQI_RELEASES_URL) { $env:KVIQI_RELEASES_URL } else { '{releases_url}' }
            $token = $env:KVIQI_TOKEN
            $setupArgs = @(if ($env:KVIQI_SETUP_ARGS) { $env:KVIQI_SETUP_ARGS -split '\s+' | Where-Object { $_ } })
            # The token works once, so it is not left behind in this session.
            Remove-Item Env:KVIQI_TOKEN, Env:KVIQI_SETUP_ARGS -ErrorAction SilentlyContinue

            # Windows on Arm runs the x64 build. A 32-bit PowerShell on 64-bit Windows names the real one in PROCESSOR_ARCHITEW6432.
            $arch = if ($env:PROCESSOR_ARCHITEW6432) { $env:PROCESSOR_ARCHITEW6432 } else { $env:PROCESSOR_ARCHITECTURE }
            if ($arch -notin 'AMD64', 'ARM64') {
                throw "kviqi: there is no download for $arch yet."
            }
            $file = 'kviqi-x86_64-pc-windows-msvc.zip'

            $work = Join-Path ([IO.Path]::GetTempPath()) ('kviqi-' + [guid]::NewGuid())
            New-Item -ItemType Directory -Path $work | Out-Null
            try {
                [Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
                Write-Host "Downloading $file..."
                try {
                    Invoke-WebRequest "$releases/$file" -OutFile "$work\$file" -UseBasicParsing
                    Invoke-WebRequest "$releases/$file.sha256" -OutFile "$work\$file.sha256" -UseBasicParsing
                } catch {
                    throw "kviqi: could not download $releases/$file"
                }
                $expected = ((Get-Content "$work\$file.sha256" -Raw).Trim() -split '\s+')[0]
                if ((Get-FileHash "$work\$file" -Algorithm SHA256).Hash -ne $expected) {
                    throw 'kviqi: the download does not match its checksum, so it was not installed.'
                }

                $dir = if ($env:KVIQI_INSTALL_DIR) { $env:KVIQI_INSTALL_DIR } else { Join-Path $env:LOCALAPPDATA 'kviqi\bin' }
                New-Item -ItemType Directory -Force -Path $dir | Out-Null
                Expand-Archive "$work\$file" -DestinationPath $work -Force
                $exe = Join-Path $dir 'kviqi.exe'

                # A running program can't be overwritten, but it can be renamed out of the way.
                # Setup below stops the old one and starts the new one. Old copies still running stay until next time.
                Get-ChildItem $dir -Filter 'kviqi.exe.old-*' | Remove-Item -Force -ErrorAction SilentlyContinue
                if (Test-Path $exe) {
                    Rename-Item $exe ('kviqi.exe.old-' + [DateTime]::UtcNow.Ticks)
                }
                Move-Item "$work\kviqi.exe" $exe
                Write-Host "Installed $(& $exe --version) to $exe"

                # Read and write the registry itself, so %VARIABLES% in the PATH stay as they are.
                $environment = Get-Item 'HKCU:\Environment'
                $userPath = $environment.GetValue('Path', '', 'DoNotExpandEnvironmentNames')
                if (-not (($userPath -split ';') -contains $dir)) {
                    $newPath = if ($userPath) { $userPath.TrimEnd(';') + ';' + $dir } else { $dir }
                    Set-ItemProperty 'HKCU:\Environment' -Name Path -Value $newPath -Type ExpandString
                    # Setting and clearing a variable tells Windows the environment changed, so new terminals see the PATH.
                    [Environment]::SetEnvironmentVariable('KVIQI_INSTALLED', '1', 'User')
                    [Environment]::SetEnvironmentVariable('KVIQI_INSTALLED', $null, 'User')
                    $env:Path += ";$dir"
                    Write-Host "Added $dir to your PATH. New terminals run kviqi by name."
                }

                if ($token) {
                    & $exe setup --server $server --token $token @setupArgs
                } else {
                    & $exe status *> $null
                    if ($LASTEXITCODE -eq 0) {
                        # Already paired: this was an update, so restart on the new version.
                        & $exe setup @setupArgs
                    } else {
                        Write-Host 'Next, pair it from a terminal where claude works:'
                        Write-Host "  kviqi setup --server $server"
                        return
                    }
                }
                if ($LASTEXITCODE -ne 0) {
                    throw 'kviqi setup did not finish. See the message above.'
                }
            } finally {
                Remove-Item -Recurse -Force $work -ErrorAction SilentlyContinue
            }
        }

        PS1;

    /**
     * A PowerShell script for Windows that downloads the newest kviqi build,
     * checks it against its published checksum, puts it in
     * `%LOCALAPPDATA%\kviqi\bin` on the user's PATH, and pairs it when given
     * an install token. Run again without a token, it updates kviqi and
     * restarts it.
     */
    public function handle(string $serverUrl): string
    {
        return strtr(self::TEMPLATE, [
            '{server_url}' => $serverUrl,
            '{releases_url}' => ListRuntimeDownloads::releasesUrl(),
        ]);
    }
}
