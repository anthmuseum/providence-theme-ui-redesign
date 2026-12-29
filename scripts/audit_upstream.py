#!/usr/bin/env python3
"""Read-only upstream pull audit for CollectiveAccess Providence + ui-redesign.

Run after pulling upstream Providence updates to spot breaking design drift:
  python3 themes/ui-redesign/scripts/audit_upstream.py

Optional comparison against a previous commit/ref:
  python3 themes/ui-redesign/scripts/audit_upstream.py --since <git-ref>

Generates a concise Markdown report on stdout (or --out <path>).
Never modifies any repository file.
"""
from __future__ import annotations

import argparse
import os
import re
import subprocess
import sys
from collections import Counter
from pathlib import Path

ROOT = Path(__file__).resolve().parents[3]  # /mnt/nvme/workspaces/providence-dev
THEME = ROOT / "themes" / "ui-redesign"
LOCAL_CSS = THEME / "css" / "local.css"

WATCHED_FILES = [
    "themes/default/css/base.css",
    "themes/default/css/sets.css",
    "themes/default/css/login.css",
    "themes/default/views/pageFormat/pageHeader.php",
    "themes/default/views/pageFormat/menuBar.php",
    "themes/default/views/pageFormat/sideBar.php",
    "themes/default/views/pageFormat/pageFooter.php",
    "app/helpers/displayHelpers.php",
    "app/helpers/htmlFormHelpers.php",
    "app/helpers/printHelpers.php",
    "app/helpers/exportHelpers.php",
    "app/lib/Attributes/Values/TextAttributeValue.php",
    "assets/ca/ca.genericbundle.js",
    "assets/ca/ca.hierbrowser.js",
    "assets/ca/ca.imagescroller.js",
    "assets/ca/ca.seteditor.js",
]

NON_THEME_DIRS = [
    "app/helpers",
    "app/lib",
    "app/controllers",
    "assets/ca",
]

LEGACY_COLORS = re.compile(
    r"#(1ab3c8|138290|134959|1faa99|337ab7|286090|2e6da4|204d74|4b4a4a)\b", re.I
)
LEGACY_FONTS = re.compile(r"\b(DIN-Regular|Verdana)\b", re.I)
INLINE_STYLE = re.compile(r'style\s*=\s*["\'][^"\']+["\']', re.I)
INLINE_FONT_SIZE = re.compile(r"font-size\s*:\s*\d+(?:\.\d+)?(?:px|pt|em|rem)", re.I)
INLINE_FLOAT = re.compile(r"float\s*:\s*(left|right)", re.I)
CSS_SELECTOR_TOKEN = re.compile(r"([#.][A-Za-z_][A-Za-z0-9_-]*)")


def run_git(*args: str) -> str:
    res = subprocess.run(
        ["git", "-C", str(ROOT), *args],
        capture_output=True,
        text=True,
        check=False,
    )
    return res.stdout if res.returncode == 0 else ""


def scan_non_theme_inline_styles() -> dict[str, Counter[str]]:
    stats: dict[str, Counter[str]] = {
        "inline_style": Counter(),
        "inline_font_size": Counter(),
        "inline_float": Counter(),
    }
    for rel_dir in NON_THEME_DIRS:
        base = ROOT / rel_dir
        if not base.is_dir():
            continue
        for dirpath, _, filenames in os.walk(base):
            for fn in filenames:
                if not fn.endswith((".php", ".js")):
                    continue
                path = Path(dirpath) / fn
                rel = str(path.relative_to(ROOT))
                try:
                    text = path.read_text(encoding="utf-8", errors="replace")
                except OSError:
                    continue
                if n := len(INLINE_STYLE.findall(text)):
                    stats["inline_style"][rel] = n
                if n := len(INLINE_FONT_SIZE.findall(text)):
                    stats["inline_font_size"][rel] = n
                if n := len(INLINE_FLOAT.findall(text)):
                    stats["inline_float"][rel] = n
    return stats


def scan_default_css_legacy() -> list[tuple[str, int, int, int]]:
    rows = []
    for rel in ("themes/default/css/base.css", "themes/default/css/sets.css", "themes/default/css/login.css"):
        path = ROOT / rel
        if not path.is_file():
            continue
        text = path.read_text(encoding="utf-8", errors="replace")
        colors = len(LEGACY_COLORS.findall(text))
        fonts = len(LEGACY_FONTS.findall(text))
        small_px = sum(1 for m in re.findall(r"font-size\s*:\s*(\d+)px", text, re.I) if int(m) <= 12)
        rows.append((rel, colors, fonts, small_px))
    return rows


def check_theme_contracts() -> list[str]:
    """Verify upstream DOM/JS anchors that ui-redesign depends on."""
    checks = [
        ("app/helpers/displayHelpers.php", r"inspectorInfoRepScroller", "Inspector thumbnail scroller JS var used by sideBar.php"),
        ("app/helpers/displayHelpers.php", r"containerWidth:\s*170,\s*containerHeight:\s*170", "Hardcoded 170px scroller size replaced by sideBar.php"),
        ("app/helpers/htmlFormHelpers.php", r"function caHTMLTextInput", "Textarea inline pixel height source"),
        ("app/lib/Attributes/Values/TextAttributeValue.php", r"ql-ca-editor", "Quill rich-text editor class"),
        ("app/lib/Attributes/Values/TextAttributeValue.php", r"ckeditor-wrapper", "CKEditor 5 wrapper class"),
        ("app/helpers/exportHelpers.php", r"ca_objects_summary_file_naming|_summary_file_naming", "Summary PDF filename config hook"),
        ("themes/default/views/find/SearchBuilder/search_controls_html.php", r"#searchBuilder", "Search Builder mount element"),
    ]
    warnings = []
    for rel, pattern, desc in checks:
        path = ROOT / rel
        if not path.is_file():
            warnings.append(f"MISSING FILE `{rel}` ({desc})")
            continue
        text = path.read_text(encoding="utf-8", errors="replace")
        if not re.search(pattern, text):
            warnings.append(f"MISSING ANCHOR `{pattern}` in `{rel}` ({desc})")
    return warnings


def check_local_css_hardcoded_font_sizes() -> list[str]:
    if not LOCAL_CSS.is_file():
        return []
    hits = []
    for idx, line in enumerate(LOCAL_CSS.read_text(encoding="utf-8", errors="replace").splitlines(), 1):
        if "font-size:" in line and "var(--ca-font-size" not in line and "inherit" not in line:
            if "[style*=" in line:
                continue
            hits.append(f"L{idx}: {line.strip()}")
    return hits


def diff_watched_since(ref: str) -> str:
    return run_git("diff", "--stat", f"{ref}..HEAD", "--", *WATCHED_FILES).strip()


def build_report(since: str | None) -> str:
    lines = ["# Upstream Design-Drift Audit Report", ""]
    if since:
        lines.append(f"## Changes in Watched Upstream Files Since `{since}`")
        diff_stat = diff_watched_since(since)
        lines.append("```text\n" + (diff_stat or "(no changes in watched files)") + "\n```")
        lines.append("")

    lines.append("## Theme Integration Anchor Checks")
    warnings = check_theme_contracts()
    if warnings:
        for w in warnings:
            lines.append(f"- **WARNING:** {w}")
    else:
        lines.append("- All checked upstream anchors are present.")
    lines.append("")

    lines.append("## Hardcoded `font-size` Check in `themes/ui-redesign/css/local.css`")
    fs_hits = check_local_css_hardcoded_font_sizes()
    if fs_hits:
        for h in fs_hits:
            lines.append(f"- `{h}`")
    else:
        lines.append("- None found — all `font-size` declarations use CSS tokens or `inherit`.")
    lines.append("")

    lines.append("## Legacy Defaults in `themes/default/css/`")
    lines.append("| File | Legacy Teals/Blues | `DIN-Regular` / `Verdana` | `font-size <= 12px` |")
    lines.append("| :--- | ---: | ---: | ---: |")
    for rel, colors, fonts, small_px in scan_default_css_legacy():
        lines.append(f"| `{rel}` | {colors} | {fonts} | {small_px} |")
    lines.append("")

    stats = scan_non_theme_inline_styles()
    lines.append("## Non-Theme Code Outside `themes/` (`app/` & `assets/ca/`)")
    for key, label in (
        ("inline_style", "Inline `style=` attributes"),
        ("inline_font_size", "Inline `font-size:` rules"),
        ("inline_float", "Inline `float: left/right` rules"),
    ):
        counter = stats[key]
        lines.append(f"### {label}: {sum(counter.values())} hits across {len(counter)} files")
        for rel, count in counter.most_common(10):
            lines.append(f"- `{rel}` ({count})")
        lines.append("")

    return "\n".join(lines).rstrip() + "\n"


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--since", help="Git ref to diff watched upstream files against (e.g. ORIG_HEAD)")
    parser.add_argument("--out", help="Optional path to write the Markdown report")
    args = parser.parse_args()

    report = build_report(args.since)
    if args.out:
        Path(args.out).write_text(report, encoding="utf-8")
        print(f"Wrote audit report to {args.out}")
    else:
        print(report)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
