import { spawnSync } from 'node:child_process';
import { readFile, writeFile } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const frontendDirectory = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const projectDirectory = resolve(frontendDirectory, '..');
const changelogPath = resolve(projectDirectory, 'CHANGELOG.md');
const generatorPath = resolve(frontendDirectory, 'node_modules/.bin/conventional-changelog');
const startMarker = '<!-- BEGIN GENERATED COMMIT SUMMARY -->';
const endMarker = '<!-- END GENERATED COMMIT SUMMARY -->';

const changelog = await readFile(changelogPath, 'utf8');

if (!changelog.includes(startMarker) || !changelog.includes(endMarker)) {
  throw new Error('CHANGELOG.md is missing the generated summary markers.');
}

const tagResult = spawnSync('git', ['describe', '--tags', '--abbrev=0'], {
  cwd: projectDirectory,
  encoding: 'utf8',
});
const latestTag = tagResult.status === 0 ? tagResult.stdout.trim() : null;
const generatorArguments = ['--preset', 'conventionalcommits', '--infile', '/dev/null', '--stdout'];

if (latestTag) {
  generatorArguments.push('--from', latestTag);
}

const result = spawnSync(generatorPath, generatorArguments, {
  cwd: projectDirectory,
  encoding: 'utf8',
});

if (result.status !== 0) {
  process.stderr.write(result.stderr);
  process.exit(result.status ?? 1);
}

const summary = result.stdout.replace(/^## .*\r?\n/m, '').trim();
const replacement =
  summary || '_No feature, fix, or performance commits since the latest step or version tag._';
const markedSummary = `${startMarker}\n${replacement}\n${endMarker}`;
const updatedChangelog = changelog.replace(
  new RegExp(`${startMarker}[\\s\\S]*?${endMarker}`),
  markedSummary,
);

await writeFile(changelogPath, updatedChangelog);
process.stdout.write('Updated CHANGELOG.md from Conventional Commits.\n');
