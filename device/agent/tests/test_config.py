import json, tempfile, unittest
from pathlib import Path
from app.config import Config, validate_server_url


class ConfigTest(unittest.TestCase):
    def test_https_is_accepted_and_trailing_slash_removed(self):
        self.assertEqual('https://restaurante.example', validate_server_url('https://restaurante.example/'))

    def test_plain_http_is_rejected_for_remote_hosts(self):
        for url in ['http://restaurante.example', 'ftp://restaurante.example', 'restaurante.example', '', None]:
            with self.subTest(url=url), self.assertRaises(ValueError):
                validate_server_url(url)

    def test_plain_http_is_allowed_only_for_localhost(self):
        for url in ['http://localhost:8000', 'http://127.0.0.1:8011']:
            with self.subTest(url=url):
                self.assertEqual(url, validate_server_url(url))

    def _load(self, raw):
        with tempfile.TemporaryDirectory() as d:
            p = Path(d) / 'device.json'
            p.write_text(json.dumps(raw), encoding='utf-8')
            return Config.load(p)

    def test_load_rejects_insecure_url_and_placeholder_token(self):
        base = {'server_url': 'https://restaurante.example', 'device_id': 'tv-01', 'device_token': 'secret'}
        self.assertEqual('https://restaurante.example', self._load(base).server_url)
        with self.assertRaises(ValueError):
            self._load(base | {'server_url': 'http://restaurante.example'})
        with self.assertRaises(ValueError):
            self._load(base | {'device_token': 'REPLACE_WITH_UNIQUE_SECRET'})
        with self.assertRaises(ValueError):
            self._load(base | {'device_id': ''})


if __name__ == '__main__': unittest.main()
