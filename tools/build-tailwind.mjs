// Tailwind CSS v4 derleyicisi (CLI gerektirmez). Kullanım: node tools/build-tailwind.mjs
// Gereksinim: npm i tailwindcss (yalnızca geliştirme makinesinde; sunucuda Node gerekmez)
import { compile } from 'tailwindcss';
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const root = resolve(here, '..');
const require = createRequire(import.meta.url);
const twDir = dirname(require.resolve('tailwindcss/package.json'));

const input = readFileSync(resolve(here, 'tailwind-input.css'), 'utf8');
const compiler = await compile(input, {
  base: here,
  loadStylesheet: async (id, base) => {
    const file = id === 'tailwindcss' ? resolve(twDir, 'index.css')
      : id.startsWith('tailwindcss/') ? resolve(twDir, id.slice(12) + (id.endsWith('.css') ? '' : '.css'))
      : resolve(base, id);
    return { path: file, base: dirname(file), content: readFileSync(file, 'utf8') };
  },
});
const src = readFileSync(resolve(root, 'index.php'), 'utf8');
const candidates = new Set(src.match(/[^\s"'`<>=;{}()]+(?:\([^\s"'`<>]*\))?/g) || []);
// Köşeli parantezli sınıflar için ek tarama
(src.match(/[\w\u0080-\uFFFF:!\-\/\[\]&.'()#%@>*]+/g) || []).forEach(c => candidates.add(c));
const css = compiler.build([...candidates]);
writeFileSync(resolve(root, 'assets/css/tailwind.css'), css);
console.log('assets/css/tailwind.css', css.length, 'bayt');
