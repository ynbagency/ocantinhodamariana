"""Best-effort device facts for the heartbeat. Every probe may fail (non-Pi hardware, no network):
a missing value is simply omitted, and nothing here ever raises."""
from pathlib import Path
import shutil, socket


def _read(path):
    try:
        return Path(path).read_text(encoding='utf-8').strip()
    except OSError:
        return None


def _ip():
    # A UDP "connect" picks the outbound interface without sending any packet.
    try:
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as s:
            s.connect(('192.0.2.1', 9))
            return s.getsockname()[0]
    except OSError:
        return None


def collect(data_dir):
    facts = {'hostname': socket.gethostname()[:120] or None, 'ip': _ip()}
    try:
        usage = shutil.disk_usage(data_dir)
        facts['disk_free_mb'] = usage.free // (1024 * 1024)
        facts['disk_total_mb'] = usage.total // (1024 * 1024)
    except OSError:
        pass
    temp = _read('/sys/class/thermal/thermal_zone0/temp')
    if temp and temp.lstrip('-').isdigit():
        facts['temperature_c'] = round(int(temp) / 1000, 1)
    uptime = _read('/proc/uptime')
    if uptime:
        try:
            facts['uptime_s'] = int(float(uptime.split()[0]))
        except (ValueError, IndexError):
            pass
    return {k: v for k, v in facts.items() if v is not None}
