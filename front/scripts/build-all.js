import { execSync } from 'child_process'
import { readFileSync, writeFileSync, existsSync, mkdirSync, copyFileSync, readdirSync, unlinkSync } from 'fs'
import { join, dirname } from 'path'
import { fileURLToPath } from 'url'
import readline from 'readline'

const __dirname = dirname(fileURLToPath(import.meta.url))
const ROOT = join(__dirname, '..')
const UPDATER_KEY_PW = 'amh-updater-key'

function rl() {
  return readline.createInterface({ input: process.stdin, output: process.stdout })
}

function ask(q) {
  return new Promise((resolve) => {
    const i = rl()
    i.question(q, (a) => { i.close(); resolve(a.trim()) })
  })
}

function run(cmd, opts = {}) {
  console.log(`\n\x1b[36m> ${cmd}\x1b[0m`)
  execSync(cmd, { cwd: ROOT, stdio: 'inherit', ...opts })
}

function runCapture(cmd, opts = {}) {
  console.log(`\n\x1b[36m> ${cmd}\x1b[0m`)
  return execSync(cmd, { cwd: ROOT, encoding: 'utf-8', ...opts })
}

async function main() {
  const args = process.argv.slice(2)
  // --no-publish : build complet et latest.json LOCAL uniquement (aucune copie
  // vers le repo releases, aucun git commit/push). Sert à tester les artefacts
  // réels avant de publier définitivement la version.
  const noPublish = args.includes('--no-publish')
  const positional = args.filter((a) => !a.startsWith('--'))
  const pkg = JSON.parse(readFileSync(join(ROOT, 'package.json'), 'utf-8'))
  const tauriConf = JSON.parse(readFileSync(join(ROOT, 'src-tauri', 'tauri.conf.json'), 'utf-8'))
  const currentVersion = pkg.version || tauriConf.version || '1.0.0'

  console.log(`\n\x1b[35m═══════════════════════════════════════`)
  console.log(`  AMH Build & Release Script`)
  console.log(`  Version actuelle : v${currentVersion}`)
  if (noPublish) console.log(`  \x1b[33mMODE TEST : build local, aucune publication\x1b[0m`)
  console.log(`═══════════════════════════════════════\x1b[0m`)

  let newVersion = positional[0] ? positional[0].replace(/^v/i, '') : (await ask(`Nouvelle version (laisser vide pour v${currentVersion}) : `)) || currentVersion
  newVersion = newVersion.replace(/^v/i, '')
  if (!/^\d+\.\d+\.\d+/.test(newVersion)) {
    console.log(`\x1b[31mFormat invalide. Utilisez semver (ex: 1.0.1).\x1b[0m`)
    process.exit(1)
  }

  if (newVersion !== currentVersion) {
    pkg.version = newVersion
    tauriConf.version = newVersion
    writeFileSync(join(ROOT, 'package.json'), JSON.stringify(pkg, null, 2) + '\n')
    writeFileSync(join(ROOT, 'src-tauri', 'tauri.conf.json'), JSON.stringify(tauriConf, null, 2) + '\n')

    const gradlePath = join(ROOT, 'android', 'app', 'build.gradle')
    if (existsSync(gradlePath)) {
      let gradle = readFileSync(gradlePath, 'utf-8')
      const versionCode = newVersion.replace(/[^0-9]/g, '').slice(0, 8) || '1'
      gradle = gradle.replace(/versionName\s+"[^"]+"/, `versionName "${newVersion}"`)
      gradle = gradle.replace(/versionCode\s+\d+/, `versionCode ${versionCode}`)
      writeFileSync(gradlePath, gradle)
      console.log(`\x1b[32m✓ Version Android mise à jour : ${newVersion} (code ${versionCode})\x1b[0m`)
    }

    console.log(`\x1b[32m✓ Version mise à jour : v${currentVersion} → v${newVersion}\x1b[0m`)
  }

  const notes = positional[1] || (await ask('Notes de version (pour latest.json) : ')) || `Version ${newVersion}`

  console.log(`\n\x1b[33mÉtape 1/4 : npm run build (Vite)\x1b[0m`)
  run('npm run build')

  console.log(`\n\x1b[33mÉtape 2/4 : Tauri build (.exe)\x1b[0m`)
  let signature = ''
  const keyPath = join(ROOT, 'src-tauri', 'updater.key')
  try {
    const env = {
      ...process.env,
      TAURI_SIGNING_PRIVATE_KEY: keyPath,
      TAURI_SIGNING_PRIVATE_KEY_PASSWORD: UPDATER_KEY_PW,
    }
    run('npm run tauri build', { env })
  } catch {
    console.log(`\x1b[31m  ⚠ Tauri build échoué\x1b[0m`)
    process.exit(1)
  }

  console.log(`\n\x1b[33mÉtape 3/4 : Capacitor sync + build APK\x1b[0m`)
  run('npx cap sync')

  const apkDir = join(ROOT, 'android', 'app', 'build', 'outputs', 'apk', 'debug')
  const apkName = `AMH-Controle_${newVersion}.apk`
  const apkBuildStartedAt = Date.now()
  let apkReady = false
  let apkBuildOk = false
  try {
    run(join(ROOT, 'android', 'gradlew') + ' assembleDebug', { cwd: join(ROOT, 'android') })
    apkBuildOk = true
  } catch (e) {
    console.log(`\x1b[31m  ⚠ Build APK automatique échoué.\x1b[0m`)
    console.log(`  → Ouvrez Android Studio : npx cap open android`)
    console.log(`  → Build > Build Bundle(s) / APK > Build APK`)
    console.log(`  → Puis relancez ce script ou générez latest.json manuellement.\x1b[0m`)
  }

  // Selon la version d'AGP, Gradle produit `app-debug.apk` ou
  // `app-debug_V<version>.apk`. On détecte le fichier APRÈS le build pour ne
  // jamais récupérer un APK périmé laissé par une exécution précédente.
  const builtApk = [
    join(apkDir, 'app-debug.apk'),
    join(apkDir, `app-debug_V${newVersion}.apk`),
  ].find((p) => existsSync(p)) || join(apkDir, 'app-debug.apk')

  // Ne publier QUE l'APK produit par ce build : un APK ancien/portant un autre
  // numéro de version ne doit jamais être recopié ni signé sous le nouveau nom.
  const dstApk = join(apkDir, apkName)
  if (existsSync(dstApk)) unlinkSync(dstApk)
  // Gradle peut considérer l'APK UP-TO-DATE et ne pas le réécrire : on vérifie
  // donc sa version via output-metadata.json plutôt que sa date de modification.
  let apkValid = false
  if (apkBuildOk && existsSync(builtApk)) {
    const metaPath = join(apkDir, 'output-metadata.json')
    if (existsSync(metaPath)) {
      try {
        const meta = JSON.parse(readFileSync(metaPath, 'utf-8'))
        const builtApkName = builtApk.split(/[\\/]/).pop()
        const element = (meta.elements || []).find((e) =>
          e.outputFile === builtApkName || e.outputFile === 'app-debug.apk'
        )
        apkValid = !!element && element.versionName === newVersion
      } catch {
        apkValid = false
      }
    }
  }
  if (apkValid) {
    copyFileSync(builtApk, dstApk)
    apkReady = true
    console.log(`\x1b[32m  APK copié : app-debug.apk → ${apkName} (version ${newVersion})\x1b[0m`)
  } else {
    console.log(`\x1b[31m  ⚠ Aucun APK valide pour ${newVersion} : plateforme android omise du latest.json.\x1b[0m`)
  }

  console.log(`\n\x1b[33mÉtape 4/4 : Génération latest.json\x1b[0m`)
  const nsisDir = join(ROOT, 'src-tauri', 'target', 'release', 'bundle', 'nsis')
  const fs = await import('fs')
  let zipName = ''
  let zipPath = ''

  if (existsSync(nsisDir)) {
    const expected = `AMH-Contrôle_${newVersion}_x64-setup.nsis.zip`
    const zips = fs.readdirSync(nsisDir).filter(f => f.endsWith('.zip'))
    // Ne jamais publier le zip d'une autre version (ex. ancien 2.0.1).
    zipName = zips.find(f => f === expected) || zips.find(f => f.includes(newVersion)) || ''
    if (zipName) {
      zipPath = join(nsisDir, zipName)
      console.log(`\x1b[32m  ✓ .zip trouvé : ${zipName}\x1b[0m`)
    }
  }
  if (!zipPath) {
    console.log(`\x1b[31m  ⚠ Aucun .zip pour la version ${newVersion} trouvé dans ${nsisDir}\x1b[0m`)
    console.log(`\x1b[31m  Publication annulée : l'installateur Windows de ${newVersion} n'a pas été produit.\x1b[0m`)
    process.exit(1)
  }

  function signFile(filePath) {
    if (!filePath || !existsSync(filePath) || !existsSync(keyPath)) return ''
    try {
      const out = runCapture(`npx tauri signer sign --private-key-path "${keyPath}" --password "${UPDATER_KEY_PW}" "${filePath}"`, { stdio: [undefined, 'pipe', 'pipe'] })
      const m = out.match(/sign(?:ing|ature):\s*(\S+)/i)
      return m ? m[1] : ''
    } catch {
      console.log(`\x1b[33m  Signature non extraite pour ${filePath}. Vous pouvez l'ajouter manuellement.\x1b[0m`)
      return ''
    }
  }

  if (!signature && zipPath && existsSync(zipPath)) {
    signature = signFile(zipPath)
  }

  const apkSignature = apkReady ? signFile(dstApk) : ''

  const latestJsonPath = join(ROOT, 'src-tauri', 'latest.json')
  const PUBLIC_REPO_DIR = 'D:\\P_Projet\\amh-controle-releases'
  const platforms = {}
  if (zipPath && signature) {
    platforms['windows-x86_64'] = {
      signature,
      url: `https://raw.githubusercontent.com/elhaddadtech/amh-controle-releases/main/v${newVersion}/${encodeURIComponent(zipName)}`,
    }
  }
  if (apkReady && apkSignature) {
    platforms['android'] = {
      signature: apkSignature,
      url: `https://raw.githubusercontent.com/elhaddadtech/amh-controle-releases/main/v${newVersion}/${apkName}`,
    }
  }
  if (Object.keys(platforms).length === 0) {
    console.log(`\x1b[31m  ⚠ Aucune plateforme signée : latest.json non généré.\x1b[0m`)
    process.exit(1)
  }
  if (!platforms['windows-x86_64']) {
    console.log(`\x1b[31m  ⚠ Plateforme Windows ou signature manquante : publication annulée.\x1b[0m`)
    process.exit(1)
  }
  const updateJson = {
    version: newVersion,
    notes,
    pub_date: new Date().toISOString(),
    platforms,
  }
  writeFileSync(latestJsonPath, JSON.stringify(updateJson, null, 2))
  console.log(`\x1b[32m✓ latest.json généré : src-tauri/latest.json\x1b[0m`)

  if (noPublish) {
    console.log(`\n\x1b[33mMode --no-publish : artefacts et latest.json locaux uniquement.`)
    console.log(`  Aucune copie vers ${PUBLIC_REPO_DIR}, aucun git push.\x1b[0m`)
  } else if (existsSync(PUBLIC_REPO_DIR)) {
    console.log(`\n\x1b[33mPublication vers le repo public...\x1b[0m`)
    const versionDir = join(PUBLIC_REPO_DIR, `v${newVersion}`)
    if (!existsSync(versionDir)) mkdirSync(versionDir, { recursive: true })
    if (platforms['windows-x86_64']) copyFileSync(zipPath, join(versionDir, zipName))
    if (platforms['android']) copyFileSync(dstApk, join(versionDir, apkName))
    fs.writeFileSync(join(PUBLIC_REPO_DIR, 'latest.json'), JSON.stringify(updateJson, null, 2) + '\n')
    try {
      runCapture('git add -A && git commit -m "release v' + newVersion + '" && git push', { cwd: PUBLIC_REPO_DIR })
      console.log(`\x1b[32m✓ Publié sur le repo public (tag v${newVersion})\x1b[0m`)
    } catch {
      console.log(`\x1b[33m  ⚠ Publication manuelle nécessaire :\x1b[0m`)
      console.log(`  cd ../amh-controle-releases`)
      console.log(`  git add -A && git commit -m "release v${newVersion}" && git push`)
    }
  }

  console.log(`\n\x1b[35m═══════════════════════════════════════`)
  console.log(`  Build terminé !`)
  console.log(`═══════════════════════════════════════\x1b[0m`)
  if (platforms['windows-x86_64']) console.log(`\n📦 Installateur .exe:\n   ${zipPath}`)
  if (platforms['android']) console.log(`\n📱 APK:\n   android/app/build/outputs/apk/debug/${apkName}`)
  console.log(`\n📄 latest.json:\n   src-tauri/latest.json`)
  if (signature) console.log(`\x1b[32m✓ Signature incluse dans latest.json\x1b[0m`)
  console.log(`\n🚀 Prochaine release : npm run release -- 2.0.x "notes"`)
  if (noPublish) console.log(`   Publier ensuite avec : npm run release -- ${newVersion} "${notes}"\n`)
  else console.log('')
}

main().catch((e) => { console.error(e); process.exit(1) })
