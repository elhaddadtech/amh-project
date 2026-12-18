/**
 * Lint simple sans dependance externe :
 *  - verification syntaxique des fichiers .js via `node --check`
 *  - compilation SFC (.vue) via @vue/compiler-sfc (script + template)
 * Usage : npm run lint
 */
import { readdirSync, statSync, readFileSync } from 'node:fs'
import { join, relative, extname, dirname } from 'node:path'
import { spawnSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const srcDir = join(root, 'src')
const errors = []
let checkedJs = 0
let checkedVue = 0

async function main() {
  const sfc = await import('@vue/compiler-sfc')

  function checkVue(file) {
    const source = readFileSync(file, 'utf8')
    const rel = relative(root, file)
    try {
      const { descriptor, errors: parseErrors } = sfc.parse(source, { filename: file })
      if (parseErrors?.length) {
        for (const e of parseErrors) errors.push(`${rel}: ${e.message || e}`)
        return
      }
      const id = rel.replace(/[^a-z0-9]/gi, '')
      if (descriptor.script || descriptor.scriptSetup) {
        sfc.compileScript(descriptor, { id })
      }
      if (descriptor.template) {
        const res = sfc.compileTemplate({
          source: descriptor.template.content,
          filename: file,
          id,
          scoped: descriptor.styles?.some((s) => s.scoped),
        })
        if (res.errors?.length) {
          for (const e of res.errors) errors.push(`${rel}: ${e.message || e}`)
        }
      }
    } catch (e) {
      errors.push(`${rel}: ${e?.message || e}`)
    }
  }

  function checkFile(full) {
    const ext = extname(full)
    const rel = relative(root, full)
    if (ext === '.vue') {
      checkVue(full)
      checkedVue += 1
    } else if (ext === '.js' || ext === '.mjs') {
      const res = spawnSync(process.execPath, ['--check', full], { encoding: 'utf8' })
      if (res.status !== 0) {
        const msg = (res.stderr || res.stdout || 'Erreur de syntaxe').trim().split('\n').slice(0, 3).join(' | ')
        errors.push(`${rel}: ${msg}`)
      }
      checkedJs += 1
    }
  }

  function walk(dir) {
    for (const name of readdirSync(dir)) {
      const full = join(dir, name)
      const st = statSync(full)
      if (st.isDirectory()) walk(full)
      else checkFile(full)
    }
  }

  walk(srcDir)
  console.log(`Lint termine : ${checkedVue} fichier(s) .vue, ${checkedJs} fichier(s) .js verifies.`)
  if (errors.length) {
    console.error(`\n${errors.length} erreur(s) :`)
    for (const e of errors) console.error(`  - ${e}`)
    process.exit(1)
  }
  console.log('Aucune erreur de syntaxe.')
}

main().catch((e) => {
  console.error(e)
  process.exit(1)
})
