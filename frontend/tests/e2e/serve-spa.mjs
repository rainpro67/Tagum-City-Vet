import http from 'node:http'
import fs from 'node:fs'
import path from 'node:path'

const root = path.resolve(process.cwd(), 'dist/spa')
const mime = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.ico': 'image/x-icon',
  '.woff2': 'font/woff2'
}

http
  .createServer((req, res) => {
    const cleanUrl = (req.url || '/').split('?')[0]
    let filePath = path.join(root, cleanUrl === '/' ? 'index.html' : cleanUrl)
    if (!fs.existsSync(filePath) || fs.statSync(filePath).isDirectory()) {
      filePath = path.join(root, 'index.html')
    }
    const ext = path.extname(filePath)
    res.writeHead(200, {
      'Content-Type': mime[ext] || 'application/octet-stream'
    })
    fs.createReadStream(filePath).pipe(res)
  })
  .listen(4173, '127.0.0.1', () => {
    console.log('SPA server listening on http://127.0.0.1:4173')
  })
