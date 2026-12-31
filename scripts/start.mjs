// Prepares whatever is missing and starts the API and the storefront together.
// Both "npm run dev" and start.cmd end up here. It only uses modules that come with Node.
import { spawn, spawnSync } from 'node:child_process'
import { randomBytes } from 'node:crypto'
import { copyFileSync, existsSync, mkdtempSync, readFileSync, readdirSync, renameSync, statSync, writeFileSync } from 'node:fs'
import { connect } from 'node:net'
import { tmpdir } from 'node:os'
import { delimiter, dirname, join, resolve } from 'node:path'
import { setTimeout as sleep } from 'node:timers/promises'
import { fileURLToPath } from 'node:url'

const isWindows = process.platform === 'win32'
const root = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const api = join(root, 'Backend', 'laravel')
const web = join(root, 'Frontend', 'vue-project')
const env = { ...process.env }

const say = (text) => console.log(`\x1b[36m[sharkyfy]\x1b[0m ${text}`)
class Stop extends Error {}

function run(what, command, args, options) {
  const { status, error } = spawnSync(command, args, { stdio: 'inherit', env, ...options })
  if (error || status !== 0) throw new Stop(`${what} failed${error ? `: ${error.message}` : '. The reason is just above.'}`)
}
const read = (command, args) => (spawnSync(command, args, { env, encoding: 'utf8', windowsHide: true }).stdout ?? '').trim()
const onPath = (name) => read(isWindows ? 'where' : 'which', isWindows ? [name] : ['-a', name]).split(/\r?\n/).filter(Boolean)
const list = (folder) => (existsSync(folder) ? readdirSync(folder).map((name) => join(folder, name)) : [])

/** Laragon installs PHP and Composer in its own folder and does not always add them to PATH. */
function laragonFolders() {
  if (process.env.LARAGON_ROOT) return [process.env.LARAGON_ROOT]
  if (!isWindows) return []
  const usual = [...'CDEFGH'].map((letter) => `${letter}:\\laragon`).filter(existsSync)
  if (usual.length) return usual
  return read('powershell', ['-NoProfile', '-Command', '(Get-Process laragon,mysqld -ErrorAction SilentlyContinue).Path'])
    .split(/\r?\n/).filter(Boolean).map((path) => path.replace(/\\(bin\\.*|[^\\]+)$/i, ''))
}
const laragon = laragonFolders()

function findPhp() {
  const exe = isWindows ? 'php.exe' : 'php'
  const found = [...onPath('php').filter((path) => !isWindows || /\.exe$/i.test(path)), ...laragon.flatMap((folder) => list(join(folder, 'bin', 'php')).map((version) => join(version, exe)))]
  const versions = [...new Set(found)].filter(existsSync)
    .map((path) => ({ path, version: Number(read(path, ['-r', 'echo PHP_VERSION_ID;'])) || 0 }))
  // The first one on PATH wins if it is recent enough, and otherwise the newest.
  const usable = versions.filter((php) => php.version >= 80200)
  if (usable.length) return onPath('php').includes(usable[0].path) ? usable[0].path : usable.sort((a, b) => b.version - a.version)[0].path
  throw new Stop(versions.length
    ? 'Sharkyfy needs PHP 8.2 or newer. In Laragon: Menu > PHP > Version.'
    : 'PHP was not found. Open Laragon, or set LARAGON_ROOT to the folder where it is installed.')
}

/** Turns on the PHP extensions the API needs for this run, without editing php.ini. OPcache keeps the compiled code in memory. */
function enableExtensions(php) {
  const loaded = () => read(php, ['-m']).toLowerCase().split(/\s+/)
  const missing = (names) => names.filter((name) => !loaded().includes(name))
  const required = ['curl', 'fileinfo', 'mbstring', 'openssl', 'pdo_mysql']
  const wanted = missing([...required, 'zip', 'opcache'])
  if (!wanted.length) return

  const configured = read(php, ['-r', "echo ini_get('extension_dir');"])
  const folder = [configured, join(dirname(php), 'ext')].find((path) => path && existsSync(path)) ?? ''
  const available = wanted.filter((name) => existsSync(join(folder, isWindows ? `php_${name}.dll` : `${name}.so`)))
  const ini = mkdtempSync(join(tmpdir(), 'sharkyfy-php-'))
  writeFileSync(join(ini, 'sharkyfy.ini'), [`extension_dir="${folder}"`, ...available.map((name) => `${name === 'opcache' ? 'zend_extension' : 'extension'}=${name}`)].join('\n'))
  // An empty first entry keeps the folder PHP already reads.
  env.PHP_INI_SCAN_DIR = `${process.env.PHP_INI_SCAN_DIR ?? ''}${delimiter}${ini}`

  const still = missing(required)
  if (still.length) throw new Stop(`PHP is missing these extensions: ${still.join(', ')}. In Laragon: Menu > PHP > Extensions.`)
}

function installPhpPackages(php) {
  const installed = join(api, 'vendor', 'composer', 'installed.json')
  if (existsSync(join(api, 'vendor', 'autoload.php')) && existsSync(installed) && statSync(installed).mtimeMs >= statSync(join(api, 'composer.lock')).mtimeMs) return
  say('Installing the backend packages. The first time takes a few minutes.')
  const composer = [
    ...onPath('composer').flatMap((path) => (isWindows ? [join(dirname(path), 'composer.phar')] : [path])),
    ...laragon.map((folder) => join(folder, 'bin', 'composer', 'composer.phar')),
  ].find(existsSync)
  if (!composer) throw new Stop('Composer was not found. Install it from https://getcomposer.org and try again.')
  run('Installing the backend packages', php, [composer, 'install', '--no-interaction', '--optimize-autoloader'], { cwd: api })
}

function installWebPackages() {
  const installed = join(web, 'node_modules', '.package-lock.json')
  const lock = JSON.parse(readFileSync(join(web, 'package-lock.json'), 'utf8')).packages
  const current = existsSync(installed) ? JSON.parse(readFileSync(installed, 'utf8')).packages : {}
  if (Object.entries(lock).every(([name, { version, optional }]) => !name || optional || current[name]?.version === version)) return
  say('Installing the storefront packages.')
  run('Installing the storefront packages', 'npm', ['install', '--no-fund', '--no-audit'], { cwd: web, shell: isWindows })
}

function readSettings(php) {
  const file = join(api, '.env')
  if (existsSync(file) && /^DB_CONNECTION=sqlite/m.test(readFileSync(file, 'utf8'))) {
    renameSync(file, `${file}.backup`)
    say('The old .env used SQLite. It is now .env.backup and a new one points to MySQL.')
  }
  if (!existsSync(file)) copyFileSync(`${file}.example`, file)
  const value = (name) => readFileSync(file, 'utf8').match(new RegExp(`^${name}=[ \\t]*"?([^"\\r\\n]*)`, 'm'))?.[1].trim() ?? ''
  if (!value('APP_KEY')) run('Creating the application key', php, ['artisan', 'key:generate', '--ansi'], { cwd: api })
  return { host: value('DB_HOST') || '127.0.0.1', port: Number(value('DB_PORT')) || 3306, database: value('DB_DATABASE') }
}

const answers = (port, host = '127.0.0.1') => new Promise((done) => {
  const socket = connect({ port, host, timeout: 1500 })
  const end = (result) => { socket.destroy(); done(result) }
  socket.once('connect', () => end(true)).once('error', () => end(false)).once('timeout', () => end(false))
})

async function waitForMysql({ host, port }) {
  if (await answers(port, host)) return
  say(`MySQL is not answering on ${host}:${port}. Press "Start All" in Laragon. Waiting for it...`)
  for (let tries = 0; tries < 150; tries++) {
    await sleep(2000)
    if (await answers(port, host)) return
  }
  throw new Stop('MySQL never answered. Start it in Laragon and run this again.')
}

async function freePort(port, hosts) {
  while ((await Promise.all(hosts.map((host) => answers(port, host)))).some(Boolean)) port++
  return port
}

/** A copy of the store left open keeps its port and shows its old version, so it is closed first. */
async function closeOlderCopy(port) {
  const page = await fetch(`http://localhost:${port}/`, { signal: AbortSignal.timeout(3000) }).then((r) => r.text(), () => '')
  if (!page.includes('<title>Sharkyfy</title>')) return
  const pids = isWindows
    ? read('powershell', ['-NoProfile', '-Command', `(Get-NetTCPConnection -LocalPort ${port} -State Listen).OwningProcess`])
    : read('lsof', ['-ti', `tcp:${port}`, '-sTCP:LISTEN'])
  say('Closing the copy of the store that was still open.')
  for (const pid of new Set(pids.split(/\s+/).filter(Boolean))) {
    try {
      process.kill(Number(pid))
    } catch {
      // It closed by itself, or belongs to another user. The next free port is used then.
    }
  }
  // Its API stops a moment later.
  await sleep(1500)
}

async function startApi(php) {
  const port = await freePort(8000, ['127.0.0.1'])
  const url = `http://127.0.0.1:${port}`
  const router = join(api, 'vendor', 'laravel', 'framework', 'src', 'Illuminate', 'Foundation', 'resources', 'server.php')
  const server = spawn(php, ['-S', `127.0.0.1:${port}`, router], { cwd: join(api, 'public'), env, stdio: ['ignore', 'ignore', 'pipe'] })
  let log = ''
  server.stderr.on('data', (chunk) => {
    const lines = String(chunk).split(/\r?\n/).filter((line) => line && !/ (Accepted|Closing)$| \[\d{3}\]: |Development Server/.test(line))
    log = [log, ...lines].join('\n').slice(-2000)
    if (lines.length) console.error(lines.join('\n'))
  })
  for (let tries = 0; tries < 60 && server.exitCode === null; tries++) {
    const status = await fetch(`${url}/api/v1/categories`, { headers: { Accept: 'application/json' } }).then((r) => r.status, () => 0)
    if (status === 200) return { server, url }
    if (status >= 500) {
      server.kill()
      throw new Stop(`The API started but answers with an error. The details are at the end of ${join(api, 'storage', 'logs', 'laravel.log')}`)
    }
    await sleep(500)
  }
  server.kill()
  throw new Stop(`The API could not start on port ${port}.\n${log}`)
}

/** Without an address it creates the settings of the public demo. With it, the published store prepares its own database. */
async function publish(address) {
  const file = join(api, '.env.demo')
  if (!existsSync(file)) {
    const local = join(api, '.env')
    const mail = existsSync(local) ? readFileSync(local, 'utf8').match(/^MAIL_.*$/gm)?.join('\n').replaceAll('${APP_NAME}', 'Sharkyfy') : ''
    const secrets = { APP_KEY: `base64:${randomBytes(32).toString('base64')}`, STORE_DEMO_PASSWORD: randomBytes(9).toString('hex'), CRON_SECRET: randomBytes(24).toString('hex') }
    const settings = Object.entries(secrets).reduce((text, [name, value]) => text.replace(`\n${name}=`, `\n${name}=${value}`), readFileSync(`${file}.example`, 'utf8'))
    writeFileSync(file, `${settings}\n# Copied from .env.\n${mail ?? ''}\n`)
    say(`Created ${file}. Keep it: it has the key of the encrypted data and the password of the administrator.`)
  }
  if (!address) return say('Follow docs/DEPLOY.md, and then run this again with the address of the store.')

  const secret = readFileSync(file, 'utf8').match(/^CRON_SECRET=(\w+)/m)?.[1]
  say('Preparing the public database. The first time takes a minute or two.')
  const answer = await fetch(new URL('/api/v1/host/prepare', address), { method: 'POST', headers: { Accept: 'application/json', Authorization: `Bearer ${secret}` } })
  const body = await answer.text()
  if (!answer.ok) throw new Stop(`The store answered ${answer.status}.${answer.status === 401 ? ' CRON_SECRET is not the same in the host and in .env.demo.' : ''}\n${body.slice(0, 1500)}`)
  console.log(JSON.parse(body).output)
  say(`Ready: ${address}`)
}

async function main() {
  const [major, minor] = process.versions.node.split('.').map(Number)
  if (major < 20 || (major === 20 && minor < 19) || (major === 22 && minor < 12)) throw new Stop(`Node ${process.versions.node} is too old. Install 22.12 or newer from https://nodejs.org`)
  const publishing = process.argv.indexOf('--publish')
  if (publishing > 0) return publish(process.argv[publishing + 1])
  const php = findPhp()
  enableExtensions(php)
  installPhpPackages(php)
  installWebPackages()
  const database = readSettings(php)
  await waitForMysql(database)
  say(`Checking the "${database.database}" database.`)
  run('Preparing the database', php, ['artisan', 'store:prepare', '--ansi'], { cwd: api })
  if (!existsSync(join(api, 'public', 'storage'))) spawnSync(php, ['artisan', 'storage:link', '--force'], { cwd: api, env })
  if (process.argv.includes('--prepare-only')) return say('Ready. Start the store with "npm run dev".')

  // Built files load much faster than the development ones, but do not follow the changes in the code.
  const isBuilt = process.argv.includes('--built')
  const viteBin = join(web, 'node_modules', 'vite', 'bin', 'vite.js')
  if (isBuilt) run('Building the storefront', process.execPath, [viteBin, 'build', '--logLevel', 'warn'], { cwd: web })

  await closeOlderCopy(5173)
  const { server, url } = await startApi(php)
  const port = await freePort(5173, ['127.0.0.1', '::1'])
  const children = [server]
  let isClosing = false
  const close = (code = 0) => {
    if (isClosing) return
    isClosing = true
    for (const child of children) child.kill()
    process.exitCode = code
  }
  process.on('SIGINT', () => close()).on('SIGTERM', () => close()).on('exit', () => children.forEach((child) => child.kill()))
  server.on('exit', () => {
    if (!isClosing) say('The API stopped. Run this again to restart it.')
    close(1)
  })

  if (port !== 5173) say(`Another program, maybe an older copy of the store, is using port 5173. This one opens on ${port}.`)
  say(`API ready on ${url}. Opening the store on http://localhost:${port}. Press Ctrl + C to stop both.`)
  const vite = spawn(process.execPath, [viteBin, ...(isBuilt ? ['preview', '--strictPort'] : []), '--port', String(port), ...(process.argv.includes('--no-open') ? [] : ['--open'])], {
    cwd: web, stdio: 'inherit', env: { ...env, API_PROXY_TARGET: url },
  })
  children.push(vite)
  vite.on('exit', (code) => close(code ?? 0))
}

main().catch((error) => {
  console.error(`\n\x1b[31m[sharkyfy] ${error instanceof Stop ? error.message : error.stack}\x1b[0m\n`)
  process.exit(1)
})
