param(
    [string]$Sdk = $env:ANDROID_HOME,
    [string]$Jdk = $env:JAVA_HOME
)
$ErrorActionPreference = 'Stop'
if (!$Sdk) { $Sdk = 'C:\Program Files (x86)\Android\android-sdk' }
if (!$Jdk) { $Jdk = 'C:\Program Files\Java\jdk-25.0.2' }
$tools = Join-Path $Sdk 'build-tools/36.0.0'
$api = Join-Path $Sdk 'platforms/android-35/android.jar'
$bin = Join-Path $Jdk 'bin'
function Invoke-BuildTool($exe) {
    & $exe @args
    if ($LASTEXITCODE -ne 0) { throw "Build failed in $exe" }
}
Push-Location $PSScriptRoot
try {
    $out = 'build/' + [guid]::NewGuid().ToString('N')
    New-Item -ItemType Directory -Path "$out/classes","$out/dex" | Out-Null
    Invoke-BuildTool "$tools/aapt2.exe" compile --dir res -o "$out/res.zip"
    Invoke-BuildTool "$tools/aapt2.exe" link -I $api --manifest AndroidManifest.xml -o "$out/raw.apk" "$out/res.zip"
    Invoke-BuildTool "$bin/javac.exe" -encoding UTF-8 --release 8 -classpath $api -d "$out/classes" src/MainActivity.java
    Invoke-BuildTool "$bin/jar.exe" cf "$out/classes.jar" -C "$out/classes" .
    Invoke-BuildTool "$bin/java.exe" -cp "$tools/lib/d8.jar" com.android.tools.r8.D8 --min-api 26 --lib $api --output "$out/dex" "$out/classes.jar"
    Invoke-BuildTool "$bin/jar.exe" uf "$out/raw.apk" -C "$out/dex" classes.dex
    Invoke-BuildTool "$tools/zipalign.exe" -f -p 4 "$out/raw.apk" "$out/aligned.apk"
    $store = 'build/local.p12'
    $passwordFile = 'build/local.pass'
    if (!(Test-Path $store)) {
        $bytes = New-Object byte[] 32
        [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
        [Convert]::ToBase64String($bytes) | Set-Content $passwordFile -Encoding ascii
        Invoke-BuildTool "$bin/keytool.exe" -genkeypair -alias gamemate -keystore $store '-storepass:file' $passwordFile -keyalg RSA -keysize 3072 -validity 10000 -dname 'CN=GameMate Local'
    }
    Invoke-BuildTool "$bin/java.exe" -jar "$tools/lib/apksigner.jar" sign --ks $store --ks-pass "file:$passwordFile" --out build/GameMate.apk "$out/aligned.apk"
    Invoke-BuildTool "$bin/java.exe" -jar "$tools/lib/apksigner.jar" verify --verbose build/GameMate.apk
    Invoke-BuildTool "$tools/zipalign.exe" -c 4 build/GameMate.apk
    Get-FileHash build/GameMate.apk -Algorithm SHA256
} finally { Pop-Location }
