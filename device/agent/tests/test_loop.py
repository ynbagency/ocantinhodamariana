import tempfile, unittest
from pathlib import Path
from app.loop import sync_once
from app.store import Store


class FakeStore:
    def __init__(self, version='1', pinned=None):
        self._version = version; self._pinned = pinned; self.staged = []
    def version(self): return self._version
    def pinned(self): return self._pinned
    def stage(self, manifest, fetch):
        self.staged.append(manifest['version']); self._version = manifest['version']


class FakeClient:
    def __init__(self, version='2', fail=False):
        self.version = version; self.fail = fail; self.heartbeats = []
    def manifest(self):
        if self.fail: raise OSError('network down')
        return {'version': self.version, 'assets': []}
    def fetch(self, url): return b''
    def heartbeat(self, status): self.heartbeats.append(status)


class LoopTest(unittest.TestCase):
    def test_new_release_is_staged_when_not_pinned(self):
        store, client = FakeStore('1'), FakeClient('2')
        state = sync_once(client, store, {}, 'test')
        self.assertEqual(['2'], store.staged)
        self.assertIsNone(state['last_error'])
        self.assertIsNone(client.heartbeats[-1]['pinned_version'])

    def test_pinned_device_keeps_rolled_back_release(self):
        store, client = FakeStore('1', pinned='1'), FakeClient('2')
        state = sync_once(client, store, {}, 'test')
        self.assertEqual([], store.staged)
        self.assertEqual('1', store.version())
        self.assertEqual('1', state['pinned'])
        self.assertEqual('1', client.heartbeats[-1]['pinned_version'])
        self.assertEqual('1', client.heartbeats[-1]['content_version'])

    def test_network_failure_is_reported_not_raised(self):
        store, client = FakeStore('1'), FakeClient(fail=True)
        state = sync_once(client, store, {'last_sync': None}, 'test')
        self.assertIn('network down', state['last_error'])
        self.assertEqual('1', store.version())


class PinFileTest(unittest.TestCase):
    def test_pin_file_is_read_and_corrupt_pin_still_blocks(self):
        with tempfile.TemporaryDirectory() as d:
            s = Store(Path(d))
            self.assertIsNone(s.pinned())
            s.pin_file.write_text('42\n', encoding='utf-8')
            self.assertEqual('42', s.pinned())
            s.pin_file.write_text('../etc', encoding='utf-8')
            self.assertEqual('invalid', s.pinned())


class ManifestValidationTest(unittest.TestCase):
    def test_missing_url_or_checksum_is_value_error(self):
        with tempfile.TemporaryDirectory() as d:
            s = Store(Path(d))
            for asset in [{'path': 'index.html', 'sha256': '0' * 64}, {'path': 'index.html', 'url': '/x'},
                          {'path': 'index.html', 'url': '/x', 'sha256': 'abc'}]:
                with self.subTest(asset=asset), self.assertRaises(ValueError):
                    s.stage({'version': '9', 'assets': [asset]}, lambda _: self.fail('Must not fetch'))
            self.assertFalse(any(p.name.startswith('.staging') for p in Path(d).iterdir()))


if __name__ == '__main__': unittest.main()


class TelemetryTest(unittest.TestCase):
    def test_telemetry_is_merged_into_heartbeat(self):
        store, client = FakeStore('2'), FakeClient('2')
        sync_once(client, store, {}, 'test', lambda: {'hostname': 'cantinho-tv-01', 'disk_free_mb': 1024})
        self.assertEqual('cantinho-tv-01', client.heartbeats[-1]['hostname'])
        self.assertEqual(1024, client.heartbeats[-1]['disk_free_mb'])

    def test_failing_telemetry_never_blocks_heartbeat(self):
        def broken(): raise RuntimeError('no sensors')
        store, client = FakeStore('2'), FakeClient('2')
        state = sync_once(client, store, {}, 'test', broken)
        self.assertEqual(1, len(client.heartbeats))
        self.assertIsNone(state.get('last_error'))

    def test_collect_returns_only_known_values(self):
        from app.telemetry import collect
        with tempfile.TemporaryDirectory() as d:
            facts = collect(d)
        self.assertIn('disk_free_mb', facts)
        self.assertTrue(set(facts) <= {'hostname', 'ip', 'disk_free_mb', 'disk_total_mb', 'temperature_c', 'uptime_s'})
        self.assertNotIn(None, facts.values())
