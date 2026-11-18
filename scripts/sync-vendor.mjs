import { copyFile, mkdir, readFile, writeFile } from 'node:fs/promises';

// Serve audited, lockfile-pinned browser dependencies locally, including licenses.
const assets = {
    bootstrap: ['dist/css/bootstrap.min.css', 'dist/js/bootstrap.bundle.min.js', 'LICENSE'],
    'chart.js': ['dist/chart.umd.js', 'LICENSE.md'],
    gridstack: ['dist/gridstack.min.css', 'dist/gridstack-all.js', 'LICENSE'],
};
const versions = {};
for (const [name, files] of Object.entries(assets)) {
    const dir = `public/vendor/${name}`;
    await mkdir(dir, { recursive: true });
    for (const file of files) {
        await copyFile(`node_modules/${name}/${file}`, `${dir}/${file.split('/').at(-1)}`);
    }
    versions[name] = JSON.parse(await readFile(`node_modules/${name}/package.json`, 'utf8')).version;
}
await writeFile('public/vendor/versions.json', JSON.stringify(versions, null, 2) + '\n');
