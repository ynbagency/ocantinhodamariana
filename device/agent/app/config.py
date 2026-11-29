from dataclasses import dataclass
from pathlib import Path
from urllib.parse import urlsplit
import json, os

LOCAL_HOSTS = {'localhost', '127.0.0.1', '::1'}


def validate_server_url(url) -> str:
    """The Bearer token travels with every request, so plain HTTP is only allowed to a local dev server."""
    if not isinstance(url, str) or not url.strip():
        raise ValueError('server_url is required')
    url = url.strip().rstrip('/')
    parts = urlsplit(url)
    if not parts.hostname:
        raise ValueError('server_url must be an absolute URL')
    if parts.scheme == 'https':
        return url
    if parts.scheme == 'http' and parts.hostname in LOCAL_HOSTS:
        return url
    raise ValueError('server_url must use https (http is only allowed for localhost)')


@dataclass(frozen=True)
class Config:
    server_url: str
    device_id: str
    device_token: str
    data_dir: Path
    sync_seconds: int = 60
    port: int = 8765

    @classmethod
    def load(cls, path=None):
        path = Path(path or os.environ.get("CANTINHO_CONFIG", "/etc/cantinho/device.json"))
        raw = json.loads(path.read_text(encoding="utf-8"))
        for key in ('device_id', 'device_token'):
            if not isinstance(raw.get(key), str) or not raw[key].strip():
                raise ValueError(f'{key} is required')
        if raw['device_token'].startswith('REPLACE_'):
            raise ValueError('device_token is still the example placeholder')
        return cls(
            server_url=validate_server_url(raw.get("server_url")), device_id=raw["device_id"],
            device_token=raw["device_token"], data_dir=Path(raw.get("data_dir", "/var/lib/cantinho")),
            sync_seconds=int(raw.get("sync_seconds", 60)), port=int(raw.get("port", 8765)))
