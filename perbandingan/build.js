import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(__dirname, '..');
const css = fs.readFileSync(path.join(root, 'resources/css/hipmi.css'), 'utf8');
const marker = 'TAMPILAN ADMIN — REFRESH VISUAL';
const idx = css.indexOf(marker);
if (idx < 0) throw new Error('Marker tema tidak ditemukan');
const start = css.lastIndexOf('/*', idx);
if (start < 0) throw new Error('Awal blok tema tidak ditemukan');
const before = css.slice(0, start);

fs.writeFileSync(path.join(__dirname, 'hipmi-before.css'), before);
fs.copyFileSync(path.join(root, 'resources/css/hipmi.css'), path.join(__dirname, 'hipmi-after.css'));

const panel = fs.readFileSync(path.join(__dirname, 'panel.html'), 'utf8');
fs.writeFileSync(path.join(__dirname, 'sebelum.html'), panel.replace('__CSS_LINK__', '<link rel="stylesheet" href="hipmi-before.css">'));
fs.writeFileSync(path.join(__dirname, 'sesudah.html'), panel.replace('__CSS_LINK__', '<link rel="stylesheet" href="hipmi-after.css">'));

console.log(`beforeBytes=${before.length} afterBytes=${css.length}`);
