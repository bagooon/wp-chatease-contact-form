import { createHash } from 'node:crypto'
import { readFile, writeFile, copyFile } from 'node:fs/promises'

const plugin = await readFile('src/chatease-contact-form.php', 'utf8')
const version = /^Version:\s*(\d+\.\d+\.\d+)\s*$/m.exec(plugin)?.[1]
const pkg = JSON.parse(await readFile('package.json', 'utf8'))
const lock = JSON.parse(await readFile('package-lock.json', 'utf8'))
const tag = process.env.RELEASE_TAG || ''
if (!version || version !== pkg.version || version !== lock.version || version !== lock.packages[''].version || tag.replace(/^v/, '') !== version) {
  throw new Error('Release tag and plugin/package versions must match')
}
const zip = await readFile('dist/chatease-contact-form.zip')
const sha256 = createHash('sha256').update(zip).digest('hex')
await copyFile('dist/chatease-contact-form.zip', `dist/chatease-contact-form-${version}.zip`)
await writeFile('dist/latest.json', JSON.stringify({ version, sha256 }, null, 2) + '\n')
