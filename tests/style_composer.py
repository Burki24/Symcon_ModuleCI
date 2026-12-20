"""Exercise the style actions' PHP metadata lifecycle in isolated workspaces."""

import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]
SCRIPT = ROOT / 'scripts' / 'style-composer.php'


class StyleComposerTests(unittest.TestCase):
    def setUp(self):
        workspace = tempfile.TemporaryDirectory()
        self.addCleanup(workspace.cleanup)
        self.root = Path(workspace.name)
        self.manifest = self.root / 'composer.json'
        self.output = self.root / 'github-output'

    def invoke(self, command, argument, *, success=True):
        result = subprocess.run(
            ['php', str(SCRIPT), command, argument], cwd=self.root,
            env={**os.environ, 'GITHUB_OUTPUT': str(self.output)},
            text=True, capture_output=True
        )
        self.assertEqual(result.returncode == 0, success, result.stdout + result.stderr)

    def prepare(self, version='8.5'):
        self.invoke('prepare', version)
        line = self.output.read_text().strip()
        self.assertRegex(line, r'^fingerprint=[0-9a-f]{64}$')
        return line.split('=', 1)[1]

    def test_temporary_metadata_and_cleanup(self):
        for version in ('8.5', '8.2'):
            with self.subTest(version=version):
                token = self.prepare(version)
                self.assertEqual(json.loads(self.manifest.read_bytes()), {'require': {'php': '>=' + version}})
                subprocess.run(['php', str(ROOT / '.style' / 'json-check.php')], cwd=self.root, check=True)
                self.invoke('cleanup', token)
                self.assertFalse(self.manifest.exists())
                self.invoke('cleanup', token)
                self.output.unlink()
                self.assertEqual(list(self.root.iterdir()), [])

    def test_existing_manifest_is_never_claimed(self):
        for original in (b'{"require":{"php":"^8.1"}}\r\n', b'invalid JSON', b''):
            self.manifest.write_bytes(original)
            self.invoke('prepare', '8.5')
            self.assertFalse(self.output.exists())
            self.assertEqual(self.manifest.read_bytes(), original)

    def test_invalid_input_creates_nothing(self):
        for value in ('', '8', '8.5.0', '8.5\nbad=1', '>=8.5', '8.5 || 8.6'):
            self.invoke('prepare', value, success=False)
            self.assertEqual(list(self.root.iterdir()), [])

    def test_output_failure_rolls_back_creation(self):
        self.output.mkdir()
        self.invoke('prepare', '8.5', success=False)
        self.assertFalse(self.manifest.exists())

    def test_existing_directory_is_preserved(self):
        self.manifest.mkdir()
        self.invoke('prepare', '8.5', success=False)
        self.assertTrue(self.manifest.is_dir())

    def test_modified_manifest_survives_cleanup(self):
        token = self.prepare()
        self.manifest.write_text('{"other":true}')
        self.invoke('cleanup', token, success=False)
        self.assertEqual(self.manifest.read_text(), '{"other":true}')

    def test_unrelated_cleanup_cannot_remove_manifest(self):
        token = self.prepare()
        self.invoke('cleanup', '0' * 64, success=False)
        self.assertTrue(self.manifest.exists())
        self.invoke('cleanup', token)

    def test_dangling_symlink_is_never_followed(self):
        target = self.root / 'missing'
        try:
            self.manifest.symlink_to(target)
        except OSError as error:
            self.skipTest(str(error))
        self.invoke('prepare', '8.5', success=False)
        self.assertTrue(self.manifest.is_symlink())
        self.assertFalse(target.exists())


if __name__ == '__main__':
    unittest.main()
