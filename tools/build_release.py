"""Build the plugin distribution without development or reference files."""
from pathlib import Path
import re
import zipfile
import sys

sys.stdout.reconfigure(encoding="utf-8")

root = Path(__file__).resolve().parents[1]
source = (root / "fandoogh-core.php").read_text(encoding="utf-8-sig")
version = re.search(r"define\('FA_VERSION', '([^']+)'\)", source).group(1)
destinations = [
    root.parents[1] / f"fandoogh-framework-{version}.zip",
    root.parents[1] / f"fandoogh-framework-{version}-support-preview.zip",
]
included_dirs = {"app", "assets", "config", "docs", "modules", "languages"}
included_files = {"fandoogh-core.php", "uninstall.php", "README.md", "readme.txt"}
for destination in destinations:
    with zipfile.ZipFile(destination, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for item in sorted(root.rglob("*")):
            if not item.is_file():
                continue
            relative = item.relative_to(root)
            if relative.parts[0] in included_dirs or relative.as_posix() in included_files:
                archive.write(item, "fandoogh/" + relative.as_posix())
    with zipfile.ZipFile(destination) as archive:
        names = archive.namelist()
        assert archive.testzip() is None
        assert "fandoogh/app/Support/Module.php" in names
        assert "fandoogh/app/Support/Forms/ElementorAction.php" in names
        assert not any("node_modules/" in name or "/tests/" in name or "/.git/" in name or "frontbaz" in name for name in names)
    print(f"Release: {destination}")
    print(f"Verified: {len(names)} files, {destination.stat().st_size} bytes")
