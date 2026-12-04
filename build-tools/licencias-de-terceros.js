// Genera public/build/licencias-de-terceros.txt al compilar (npm run build).
//
// CarpiSys es obra de su autor con todos los derechos reservados, pero incluye bibliotecas de
// terceros (Laravel, React, Inertia...) con licencias permisivas (MIT, BSD, ISC, Apache, OFL) que
// piden conservar su aviso de copyright y el texto de su licencia. La compilación quita esos avisos
// de los archivos de JavaScript, así que se reúnen aquí:
//   - del lado del navegador, solo los paquetes que de verdad terminan dentro de la compilación;
//   - del lado del servidor, los paquetes de Composer de producción (sin los de desarrollo).
import fs from 'node:fs';
import path from 'node:path';

const LICENSE_FILES = /^(licen[cs]e|copying|notice)(\.(md|txt|markdown))?$/i;

function licenseText(dir) {
    let files = [];
    try {
        files = fs.readdirSync(dir).filter((f) => LICENSE_FILES.test(f)).sort();
    } catch {
        return '';
    }
    return files
        .map((f) => fs.readFileSync(path.join(dir, f), 'utf8').trim())
        .join('\n\n');
}

function block(name, version, license, text) {
    // Paquetes con licencia a elegir (p. ej. nette: BSD-3-Clause OR GPL): CarpiSys usa la permisiva.
    const options = String(license || '').split(' OR ');
    const chosen = options.length > 1 ? options.find((o) => /^(MIT|BSD|ISC|Apache)/.test(o)) : null;
    const head = `${name}${version ? ' ' + version : ''} — ${license || 'licencia no indicada'}`
        + (chosen ? ` (CarpiSys la usa bajo ${chosen})` : '');
    return `${'='.repeat(78)}\n${head}\n${'='.repeat(78)}\n\n${text || '(El paquete no incluye archivo de licencia; ver su repositorio.)'}\n`;
}

/** Raíz del paquete de node_modules que contiene el archivo (o null si es código propio). */
function packageRoot(id) {
    const clean = id.replace(/\\/g, '/').split('?')[0];
    const i = clean.lastIndexOf('/node_modules/');
    if (i < 0) return null;
    const rest = clean.slice(i + '/node_modules/'.length).split('/');
    const name = rest[0].startsWith('@') ? `${rest[0]}/${rest[1]}` : rest[0];
    return clean.slice(0, i) + '/node_modules/' + name;
}

function npmPackages(moduleIds) {
    const roots = new Set();
    for (const id of moduleIds) {
        const root = packageRoot(id);
        if (root) roots.add(root);
    }
    return [...roots]
        .map((dir) => {
            try {
                const pkg = JSON.parse(fs.readFileSync(path.join(dir, 'package.json'), 'utf8'));
                const license = typeof pkg.license === 'string' ? pkg.license : pkg.license?.type;
                return { name: pkg.name, version: pkg.version, license, text: licenseText(dir) };
            } catch {
                return null;
            }
        })
        .filter(Boolean)
        .sort((a, b) => a.name.localeCompare(b.name));
}

function composerPackages(root) {
    const file = path.join(root, 'vendor', 'composer', 'installed.json');
    if (!fs.existsSync(file)) return null;
    const data = JSON.parse(fs.readFileSync(file, 'utf8'));
    const all = Array.isArray(data) ? data : data.packages;
    const dev = new Set(data['dev-package-names'] ?? []);
    return all
        .filter((p) => !dev.has(p.name))
        .map((p) => ({
            name: p.name,
            version: p.version,
            license: (p.license ?? []).join(' OR '),
            text: licenseText(path.join(root, 'vendor', p.name)),
        }))
        .sort((a, b) => a.name.localeCompare(b.name));
}

export default function licenciasDeTerceros() {
    return {
        name: 'carpisys-licencias-de-terceros',
        apply: 'build',
        generateBundle() {
            const root = process.cwd();
            const npm = npmPackages(this.getModuleIds());
            const php = composerPackages(root);

            const parts = [
                'CarpiSys © 2026 Fabián Enrique Real Ramírez. Todos los derechos reservados (ver LICENSE).',
                '',
                'Este archivo reúne los avisos de copyright y las licencias de las bibliotecas de terceros',
                'que forman parte de CarpiSys. Esas bibliotecas conservan sus propias licencias; el aviso',
                'de derechos de CarpiSys no se aplica a ellas.',
                '',
                `PARTE 1. Interfaz (se envía al navegador): ${npm.length} paquetes`,
                '',
                ...npm.map((p) => block(p.name, p.version, p.license, p.text)),
                '',
                php
                    ? `PARTE 2. Servidor (Composer, producción): ${php.length} paquetes`
                    : 'PARTE 2. Servidor: instala las dependencias de Composer y vuelve a compilar para incluir sus licencias.',
                '',
                ...(php ?? []).map((p) => block(p.name, p.version, p.license, p.text)),
            ];

            this.emitFile({ type: 'asset', fileName: 'licencias-de-terceros.txt', source: parts.join('\n') });
        },
    };
}
