// Perbesar tipografi & tampilan UI.
// Jalankan sekali dari root project: node scripts/scale-ui.js
// Idempoten: ukuran yang sudah ada (atau sudah diperbesar) tidak diubah ulang.
import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve('resources/views');

// Ukuran teks eksplisit (px) -> naik satu tingkat.
const textMap = {
    10: 11,
    11: 12,
    12: 13,
    13: 14,
    14: 15,
    15: 16,
    26: 30,
};
// Tinggi kotak ikon/tombol (h-N w-N, px-N py-N) -> naik ~2 langkah.
const sizeMap = {
    7: 8,
    8: 9,
    9: 10,
    10: 11,
    11: 12,
    12: 14,
};
const paddingMap = {
    2: 2.5,
    2.5: 3,
};

const alt = (map) =>
    Object.keys(map)
        .sort((a, b) => Number(b) - Number(a))
        .map((k) => k.replace('.', '\\.'))
        .join('|');

const textRe = new RegExp(`text-\\[(${alt(textMap)})px\\]`, 'g');
const sizeRe = new RegExp(`(^|\\s)(-?)((?:h|w)-)(${alt(sizeMap)})(?=[\\s"'])`, 'g');
const padRe = new RegExp(`(^|\\s)((?:px|py)-)(${alt(paddingMap)})(?=[\\s"'])`, 'g');


function transform(file) {
    const before = fs.readFileSync(file, 'utf8');
    const after = before
        .replace(textRe, (_, n) => `text-[${textMap[n]}px]`)
        .replace(sizeRe, (_, sp, sign, pre, n) => `${sp}${sign}${pre}${sizeMap[n]}`)
        .replace(padRe, (_, sp, pre, n) => `${sp}${pre}${paddingMap[n]}`);
    if (after !== before) {
        fs.writeFileSync(file, after);
        return true;
    }
    return false;
}

function* walk(dir) {
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        const p = path.join(dir, entry.name);
        if (entry.isDirectory()) yield* walk(p);
        else if (entry.name.endsWith('.blade.php')) yield p;
    }
}

for (const file of walk(root)) {
    // welcome.blade.php adalah halaman stater bawaan Laravel (inline CSS), lewati.
    if (path.basename(file) === 'welcome.blade.php') continue;
    if (transform(file)) console.log('diperbarui:', path.relative(process.cwd(), file));
}
