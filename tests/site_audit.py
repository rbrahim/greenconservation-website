from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlparse

ROOT = Path(__file__).resolve().parents[1]


class AuditParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.links = []
        self.assets = []
        self.images_without_alt = []
        self.h1_count = 0
        self.title = ""
        self._in_title = False
        self.descriptions = []
        self.canonicals = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "a" and attrs.get("href"):
            self.links.append(attrs["href"])
        if tag in {"img", "script", "link", "source"}:
            ref = attrs.get("src") or attrs.get("href") or attrs.get("srcset")
            if ref:
                self.assets.append(ref.split()[0])
        if tag == "img" and "alt" not in attrs:
            self.images_without_alt.append(attrs.get("src", "unknown image"))
        if tag == "h1":
            self.h1_count += 1
        if tag == "title":
            self._in_title = True
        if tag == "meta" and attrs.get("name", "").lower() == "description":
            self.descriptions.append(attrs.get("content", ""))
        if tag == "link" and attrs.get("rel") == "canonical":
            self.canonicals.append(attrs.get("href", ""))

    def handle_endtag(self, tag):
        if tag == "title":
            self._in_title = False

    def handle_data(self, data):
        if self._in_title:
            self.title += data


def local_target(ref):
    parsed = urlparse(ref)
    if parsed.scheme or ref.startswith(("mailto:", "tel:", "#")):
        return None
    path = parsed.path
    if not path:
        return None
    target = ROOT / path.lstrip("/")
    if path.endswith("/"):
        target = target / "index.html"
    return target


errors = []
titles = {}
html_files = sorted(ROOT.rglob("*.html"))
for html_file in html_files:
    parser = AuditParser()
    parser.feed(html_file.read_text(encoding="utf-8"))
    relative = html_file.relative_to(ROOT)
    if parser.h1_count != 1:
        errors.append(f"{relative}: expected one h1, found {parser.h1_count}")
    if not parser.title.strip():
        errors.append(f"{relative}: missing title")
    elif parser.title in titles:
        errors.append(f"{relative}: duplicate title with {titles[parser.title]}")
    titles[parser.title] = relative
    if relative.name != "404.html":
        if len(parser.descriptions) != 1 or not parser.descriptions[0]:
            errors.append(f"{relative}: missing or duplicate description")
        if len(parser.canonicals) != 1:
            errors.append(f"{relative}: missing or duplicate canonical")
    for image in parser.images_without_alt:
        errors.append(f"{relative}: image missing alt: {image}")
    for ref in parser.links + parser.assets:
        target = local_target(ref)
        if target and not target.exists():
            errors.append(f"{relative}: missing local target {ref}")

all_text = "\n".join(p.read_text(encoding="utf-8", errors="ignore") for p in ROOT.rglob("*") if p.is_file() and p.suffix.lower() in {".html", ".js", ".css", ".xml", ".txt"})
if "firebase" in all_text.lower():
    errors.append("Firebase reference found in production text files")

print(f"HTML pages checked: {len(html_files)}")
print(f"Errors: {len(errors)}")
for error in errors:
    print(f"ERROR: {error}")
raise SystemExit(1 if errors else 0)
