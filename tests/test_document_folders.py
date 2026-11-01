"""Offline regression tests for document folder naming; never call an AI API."""

import os
from pathlib import Path
import sys
import tempfile
import unittest
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import rag_kurikulum as rag


class DocumentFolderNamesTest(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory(dir=os.environ["TMPDIR"])
        self.root = Path(self.temporary.name)
        self.base_patch = patch.object(rag, "BASE", self.root)
        self.base_patch.start()

    def tearDown(self):
        self.base_patch.stop()
        self.temporary.cleanup()

    def test_new_installation_uses_canonical_names(self):
        for current, legacy in [("landasan_kurikulum", "acuan"), ("referensi_pendukung", "rps_lama")]:
            self.assertEqual(rag.folder_dokumen(current, legacy), self.root / "dokumen" / current)
            self.assertFalse((self.root / "dokumen" / current).exists())

    def test_existing_legacy_folders_are_a_read_only_resolution_fallback(self):
        for current, legacy in [("landasan_kurikulum", "acuan"), ("referensi_pendukung", "rps_lama")]:
            old = self.root / "dokumen" / legacy
            old.mkdir(parents=True)
            (old / "contoh.md").write_text("Dokumen asli", encoding="utf-8")
            self.assertEqual(rag.folder_dokumen(current, legacy), old)
            self.assertFalse((self.root / "dokumen" / current).exists())
            self.assertEqual((old / "contoh.md").read_text(encoding="utf-8"), "Dokumen asli")

    def test_canonical_folder_takes_precedence_without_merging_or_deleting(self):
        for current, legacy in [("landasan_kurikulum", "acuan"), ("referensi_pendukung", "rps_lama")]:
            for name in [current, legacy]:
                (self.root / "dokumen" / name).mkdir(parents=True)
            self.assertEqual(rag.folder_dokumen(current, legacy), self.root / "dokumen" / current)
            self.assertTrue((self.root / "dokumen" / legacy).exists())

    def test_system_instruction_reads_landasan_and_uses_the_new_label(self):
        folder = self.root / "dokumen" / "landasan_kurikulum"
        folder.mkdir(parents=True)
        (folder / "pedoman.md").write_text("Pedoman wajib untuk program studi.", encoding="utf-8")
        with patch.object(rag, "DIR_ACUAN", folder):
            instruction = rag.instruksi_sistem()
        self.assertIn("LANDASAN KURIKULUM", instruction)
        self.assertIn("Pedoman wajib untuk program studi.", instruction)
        self.assertNotIn("DOKUMEN ACUAN", instruction)


if __name__ == "__main__":
    unittest.main()
