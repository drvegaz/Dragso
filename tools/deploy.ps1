# Laddar upp Dragsö-sajten med WinSCP. (-Bytet provkört som förhandsvisning mot one.com 2026-12-08 – läs den noga.)
#
#   powershell -File tools\deploy.ps1                         förhandsvisning mot Strato (ändrar ingenting)
#   powershell -File tools\deploy.ps1 -Skarpt                 laddar upp på riktigt
#   powershell -File tools\deploy.ps1 -ForstaGangen           första uppladdningen, se nedan
#   powershell -File tools\deploy.ps1 -Mal onecom …           samma sak mot one.com (dragso.se) i stället
#   powershell -File tools\deploy.ps1 -Mal onecom -Bytet      bytet till skarpt: koden + testsidans innehåll, se nedan
#
# Mål (fyll i webroten för varje mål nedan; den finns i webbhotellets kontrollpanel):
#   strato   testservern hos Strato.  Sparad webbplats i WinSCP: "strato", mappen /kunder/dragso = dragso.arcticweb.se.
#   onecom   dragso.se hos one.com.    Sparad webbplats i WinSCP: "dragso.se@ssh.dragso.se", SFTP utan skal.
#            Testsidans egna filer (flytt, karta-labb, offert) laddas aldrig upp dit.
# Lösenorden sparas bara i WinSCP, aldrig här eller i git.
#
# Bara nya och ändrade filer laddas upp, och ingenting tas bort på servern.
# ALDRIG uppladdat – det levande innehållet och inställningarna finns bara på servern:
#   cms/storage/          användare, historik, översättningar, ordlista, omgångar, formulärinskick
#   cms/site/config.php   användare och SMTP (se -ForstaGangen)
#   data/                 innehållet och språkfilerna som redaktören publicerar
#   uploads/              bilder som laddats upp i CMS:et
# Plus sådant som inte hör hemma på servern: .git, tools/, design/, router.php, *.md.
#
# -ForstaGangen laddar dessutom upp, en gång:
#   data/site.json                 startinnehållet
#   cms/storage/i18n/              översättningar, ordlista och språkinställningar (inga användare eller inskick)
#   cms/site/config.server.php     som cms/site/config.php på servern, om filen finns. Gör den från
#                                  config.exempel.php: rätt site_url och en användare med ett tillfälligt lösenord
#                                  och 'must_change' => true. Filen ligger utanför git.
#
# -Bytet (bara -Mal onecom, en gång, PLAN-ombyggnad.md Fas 6): testsidans innehåll flyttas, skripten körs inte.
#   1. Hämtar från testsidan (bara läsning) till C:\Web\Dragsö-bytet\<tid>\ (utanför git): data/, uploads/ och i
#      cms/storage/ i18n/, history/, bilder.json, nytt.json, users.json, karta3d.json, karta3d-historik.json, .htaccess.
#      Inte cache, statistik, formulärinskick, inloggningsförsök, Kom ihåg mig, flytt/ eller formular-nyckel.txt.
#   2. Döljer tyskan i kopian (published: false i cms/storage/i18n/languages.json, borta ur data/languages.json/.js).
#   3. Utan -Skarpt: förhandsvisning av koden och innehållet. Med -Skarpt: laddar upp koden, kopian och
#      cms/site/config.server.php som cms/site/config.php (fyll i SMTP-lösenordet där först, eller på servern efteråt).
#   Vägrar om data/site.json redan finns på servern (då lever innehållet där), utom med -SkrivOver.
#   Be Andreas att inte ändra på testsidan under bytet. Logga sedan in i CMS:et och publicera en gång.
param([switch]$Skarpt, [switch]$ForstaGangen, [switch]$Bytet, [switch]$SkrivOver, [switch]$Ja, [ValidateSet('strato', 'onecom')][string]$Mal = 'strato')
$ErrorActionPreference = 'Stop'

$targets = @{
  strato = @{ Session = 'strato';        Remote = '/kunder/dragso'; Name = 'Strato (test, dragso.arcticweb.se)' }
  onecom = @{ Session = 'dragso.se@ssh.dragso.se'; Remote = '/customers/3/f/9/dragso.se/httpd.www'; Name = 'dragso.se (one.com, SKARPT)' }
}
$t = $targets[$Mal]
if ($Bytet -and $Mal -ne 'onecom') { throw '-Bytet gäller bara -Mal onecom.' }
if ($Bytet -and $ForstaGangen) { throw '-Bytet ersätter -ForstaGangen; använd bara -Bytet.' }
if (-not $t.Remote) { throw "Fyll i Remote för '$Mal' i tools\deploy.ps1 (webroten på servern) först." }

$winscp = @("$env:LOCALAPPDATA\Programs\WinSCP\WinSCP.com", "$env:ProgramFiles\WinSCP\WinSCP.com", "${env:ProgramFiles(x86)}\WinSCP\WinSCP.com") |
  Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $winscp) { throw 'Hittar inte WinSCP. Installera det (winget install WinSCP.WinSCP).' }

$local = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$remote = $t.Remote.TrimEnd('/')
if (-not $remote) { $remote = '/' }

# Filmasker i WinSCP: "|" inleder det som utesluts, "/" i slutet = mapp. Masker med sökväg börjar med */.
$exclude = @(
  '.git/', '.vscode/', '.claude/', 'tools/', 'design/', 'uploads/', 'storage/',
  '*/cms/site/config.php', '*/cms/site/config.server.php', '*/data/sidor.json', '*/data/site.js', '*/data/site.*.js', '*/data/site.*.json', '*/data/languages.*',
  'router.php', 'analys.html',
  '*.md', '.gitignore', '.gitattributes', '*.bak', '*.tmp', '*.orig', 'Thumbs.db', 'desktop.ini'
)
# Testsidans egna verktyg följer inte med till skarpa (Fas 6 steg 6). flytt.php träffar också api/flytt.php.
if ($Mal -eq 'onecom') { $exclude += @('flytt.php', 'flytt-*', 'karta-labb.php', 'offert.php', 'flyttlista.html') }
if (-not $ForstaGangen) { $exclude += '*/data/site.json' }
$mask = $exclude -join '; '

$mode = if ($Skarpt -or $ForstaGangen) { '' } else { '-preview' }
$commands = @('option batch abort', 'option confirm off', "open $($t.Session)",
  "synchronize remote $mode -criteria=either -filemask=`"| $mask`" `"$local`" `"$remote`"")
$serverConfig = Join-Path $local 'cms\site\config.server.php'

function Invoke-Winscp([string[]]$cmds) {
  $f = Join-Path $env:TEMP 'dragso-deploy-steg.winscp'
  [IO.File]::WriteAllLines($f, $cmds, [Text.UTF8Encoding]::new($false))
  try { & $winscp /script="$f" | Where-Object { $_ -notmatch '^(Söker efter|Ansluter till|Autentiserar|Använder användarnamn|Autentisering med|Autentiserad|Startar sessionen|Sessionen startad|Aktiv session|I skript ska|open sftp|open ftp|batch |confirm )' } }
  finally { Remove-Item $f -ErrorAction SilentlyContinue }
}   # WinSCP:s slutkod står i $LASTEXITCODE efteråt

if ($Bytet) {
  $r = $remote.TrimEnd('/')
  # Lever innehållet redan på servern? Då skrivs det inte över av misstag.
  # (Kan också ge fel om inloggningen misslyckas; då stoppar uppladdningen längre ned ändå.)
  Invoke-Winscp @('option batch abort', 'option confirm off', "open $($t.Session)", "stat `"$r/data/site.json`"", 'exit') | Out-Null
  $finns = $LASTEXITCODE -eq 0
  if ($finns -and -not $SkrivOver) { throw "data/site.json finns redan på $($t.Name). Innehållet lever där; -Bytet skriver inte över det (utom med -SkrivOver)." }

  # 1. Hämta testsidans innehåll (bara läsning på testsidan).
  $kopia = Join-Path (Split-Path $local -Parent) ("Dragsö-bytet\" + (Get-Date -Format 'yyyy-MM-dd_HHmm'))
  New-Item -ItemType Directory -Force (Join-Path $kopia 'cms\storage') | Out-Null
  $s = $targets.strato.Remote.TrimEnd('/')
  Write-Host "Hämtar testsidans innehåll till $kopia …" -ForegroundColor Cyan
  $hamta = @('option batch abort', 'option confirm off', "open $($targets.strato.Session)",
    "synchronize local -criteria=either `"$kopia\data`" `"$s/data`"",
    "synchronize local -criteria=either `"$kopia\uploads`" `"$s/uploads`"",
    "synchronize local -criteria=either `"$kopia\cms\storage\i18n`" `"$s/cms/storage/i18n`"",
    "synchronize local -criteria=either `"$kopia\cms\storage\history`" `"$s/cms/storage/history`"")
  foreach ($fil in @('bilder.json', 'nytt.json', 'users.json', 'karta3d.json', 'karta3d-historik.json', '.htaccess')) { $hamta += "get `"$s/cms/storage/$fil`" `"$kopia\cms\storage\`"" }
  foreach ($m in @('data', 'uploads', 'cms\storage\i18n', 'cms\storage\history')) { New-Item -ItemType Directory -Force (Join-Path $kopia $m) | Out-Null }
  Invoke-Winscp ($hamta + 'exit') | Out-Host
  if ($LASTEXITCODE -ne 0) { throw 'Hämtningen från testsidan misslyckades.' }

  # 2. Tyskan dold (PHP, samma kodning som CMS:et).
  $php = @'
$k = $argv[1];
$f = "$k/cms/storage/i18n/languages.json";
$l = json_decode(file_get_contents($f), true);
foreach ($l as &$x) if (($x['code'] ?? '') === 'de') $x['published'] = false;
unset($x);
file_put_contents($f, json_encode($l, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$d = array_values(array_filter(json_decode(file_get_contents("$k/data/languages.json"), true), fn($x) => ($x['code'] ?? '') !== 'de'));
$j = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
file_put_contents("$k/data/languages.json", $j);
file_put_contents("$k/data/languages.js", "// GENERERAD av cms/ (modulen sprak).\nwindow.SITE_LANGUAGES = $j;\n");
echo 'Språk som visas: ', implode(', ', array_column($d, 'code')), "\n";
'@
  $phpFil = Join-Path $env:TEMP 'dragso-bytet-sprak.php'
  [IO.File]::WriteAllText($phpFil, "<?php`n$php", [Text.UTF8Encoding]::new($false))
  & php $phpFil $kopia
  Remove-Item $phpFil
  if ($LASTEXITCODE -ne 0) { throw 'Kunde inte dölja tyskan i kopian.' }

  # 3. Kopian upp efter koden. storage/ och uploads/ är uteslutna ur kodens synk, så de går här för sig.
  # Mapparna finns inte på en ny server; mkdir ger fel om de redan finns, därför continue. I förhandsvisningen skapas
  # inget, och en mapp som saknas ger bara ett fel i listan (continue), inte ett stopp.
  $mappar = @('cms', 'cms/site', 'cms/storage', 'cms/storage/i18n', 'cms/storage/history', 'data', 'uploads') | ForEach-Object { "mkdir `"$r/$_`"" }
  $innehall = @("synchronize remote $mode -criteria=either `"$kopia\data`" `"$r/data`"",
    "synchronize remote $mode -criteria=either `"$kopia\uploads`" `"$r/uploads`"",
    "synchronize remote $mode -criteria=either `"$kopia\cms\storage`" `"$r/cms/storage`"")
  if ($mode -eq '-preview') { $commands = @($commands[0..3]) + 'option batch continue' + $innehall }
  else { $commands = @($commands[0..2]) + 'option batch continue' + $mappar + 'option batch abort' + $commands[3] + $innehall }
  if ($Skarpt) {
    if (-not (Test-Path $serverConfig)) { throw 'cms/site/config.server.php saknas.' }
    $commands += "put `"$serverConfig`" `"$r/cms/site/config.php`""
  }
}
if ($ForstaGangen) {
  # Mapparna finns inte på en ny server (storage/ laddas aldrig upp). mkdir ger fel om de redan finns, därför continue.
  $r = $remote.TrimEnd('/')
  $commands += @('option batch continue', "mkdir `"$r/cms/storage`"", "mkdir `"$r/cms/storage/i18n`"", 'option batch abort')
  $commands += "put `"$local\cms\storage\.htaccess`" `"$r/cms/storage/.htaccess`""   # skyddet: Require all denied
  $commands += "synchronize remote -criteria=either `"$local\cms\storage\i18n`" `"$($remote.TrimEnd('/'))/cms/storage/i18n`""
  if (Test-Path $serverConfig) { $commands += "put `"$serverConfig`" `"$($remote.TrimEnd('/'))/cms/site/config.php`"" }
}
$commands += 'exit'

Write-Host "Mål: $($t.Name), $remote" -ForegroundColor Cyan
Write-Host ($(if ($Bytet -and $Skarpt) { 'BYTET: laddar upp koden, testsidans innehåll och config.php …' } elseif ($Bytet) { 'Bytet, förhandsvisning – inget laddas upp. Kopian ligger kvar för granskning.' }
  elseif ($ForstaGangen) { 'Första uppladdningen, med startinnehåll, översättningar och server-config …' }
  elseif ($Skarpt) { 'Laddar upp …' } else { 'Förhandsvisning – inget laddas upp. Kör med -Skarpt för att ladda upp.' })) -ForegroundColor Cyan
if ($Bytet -and $Skarpt -and -not $Ja -and (Read-Host 'Det här lägger testsidans innehåll och config.php på dragso.se. Skriv BYTET för att fortsätta') -ne 'BYTET') { return }
if ($ForstaGangen) {
  if (-not (Test-Path $serverConfig)) { Write-Host 'OBS: cms/site/config.server.php saknas – då finns ingen config.php på servern och CMS:et startar inte.' -ForegroundColor Yellow }
  if (-not $Ja -and (Read-Host 'Det här skriver över data/site.json, översättningarna och config.php på servern. Skriv JA för att fortsätta') -ne 'JA') { return }
}

# Kommandona går via en skriptfil, så att citattecknen i filmasken kommer fram oförändrade till WinSCP.
$script = Join-Path $env:TEMP 'dragso-deploy.winscp'
[IO.File]::WriteAllLines($script, $commands, [Text.UTF8Encoding]::new($false))
try {
  & $winscp /script="$script" | Where-Object { $_ -notmatch '^(Söker efter|Ansluter till|Autentiserar|Använder användarnamn|Autentisering med|Autentiserad|Startar sessionen|Sessionen startad|Aktiv session|I skript ska|open sftp|open ftp|batch |confirm )' }
  if ($LASTEXITCODE -ne 0) { throw "WinSCP avslutades med fel ($LASTEXITCODE)." }
} finally {
  Remove-Item $script -ErrorAction SilentlyContinue
}
if ($Bytet -and $Skarpt) { Write-Host 'Logga in i CMS:et på dragso.se och publicera en gång. Kontrollera SMTP-lösenordet i config.php.' -ForegroundColor Yellow }
if ($ForstaGangen) { Write-Host 'Logga sedan in i CMS:et och publicera en gång, så skapas data/site.js och språkfilerna.' -ForegroundColor Yellow }
