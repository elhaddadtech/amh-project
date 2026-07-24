import { readFileSync, writeFileSync } from 'fs'
import { join, dirname } from 'path'
import { fileURLToPath } from 'url'

const __dirname = dirname(fileURLToPath(import.meta.url))
const tauriConf = JSON.parse(readFileSync(join(__dirname, '..', 'src-tauri', 'tauri.conf.json'), 'utf-8'))
const pkg = JSON.parse(readFileSync(join(__dirname, '..', 'package.json'), 'utf-8'))

const version = pkg.version || tauriConf.version || '1.0.0'
const notes = process.argv[2] || `Version ${version}`

const updateJson = {
  version,
  notes,
  pub_date: new Date().toISOString(),
  platforms: {
    'windows-x86_64': {
      signature: '',
      url: `https://github.com/elhaddadtech/amh-project/releases/download/v${version}/AMH-Controle_${version}_x64-setup.nsis.zip`,
    },
  },
}

writeFileSync(join(__dirname, '..', 'src-tauri', 'latest.json'), JSON.stringify(updateJson, null, 2))
console.log(`Generated latest.json for v${version}`)
