/**
 * Génère android/.../res/xml/network_security_config.xml uniquement (plus de fichier .template.xml).
 * Hôte : IPv4 depuis VITE_API_URL (.env), sinon localhost.
 * Le package utilise "type": "module" — ESM uniquement.
 */
import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import dotenv from 'dotenv'

const __dirname = path.dirname(fileURLToPath(import.meta.url))
dotenv.config({ path: path.join(__dirname, '../.env') })

const SERVER_IP = process.env.VITE_API_URL
  ? process.env.VITE_API_URL.match(/\d+\.\d+\.\d+\.\d+/)?.[0]
  : null

const host = SERVER_IP || 'localhost'

/** Même structure qu’auparavant ; {{SERVER_IP}} est remplacée à chaque exécution */
const TEMPLATE_XML = `<?xml version="1.0" encoding="utf-8"?>
<network-security-config>
    <domain-config cleartextTrafficPermitted="true">
        <domain includeSubdomains="true">{{SERVER_IP}}</domain>
    </domain-config>
    <base-config cleartextTrafficPermitted="true" />
</network-security-config>
`

const outputPath = path.join(__dirname, '../android/app/src/main/res/xml/network_security_config.xml')

function ensureDir(p) {
  fs.mkdirSync(path.dirname(p), { recursive: true })
}

ensureDir(outputPath)

const xml = TEMPLATE_XML.replace(/\{\{SERVER_IP\}\}/g, host)
fs.writeFileSync(outputPath, xml)
console.log(`✅ network_security_config.xml généré pour : ${host}`)
