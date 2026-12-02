from pathlib import Path
import shutil
import subprocess
from pypdf import PdfReader

root = Path(__file__).resolve().parents[1]
source = root / "docs" / "note-conceptuelle.tex"
build = root / "var" / "latex"
output = root / "output" / "pdf" / "note-conceptuelle.pdf"
build.mkdir(parents=True, exist_ok=True)
output.parent.mkdir(parents=True, exist_ok=True)
compiler = shutil.which("xelatex")
if not compiler:
    raise SystemExit("Install XeLaTeX (MiKTeX or TeX Live) to build the note.")
version = subprocess.check_output([compiler, "--version"], text=True)
command = [compiler, "-interaction=nonstopmode", "-halt-on-error", "-file-line-error"]
if "MiKTeX" in version:
    command.append("--disable-installer")
command.extend(["-output-directory=" + str(build), str(source)])
for _ in range(2):
    subprocess.run(command, cwd=root, check=True)
compiled = build / "note-conceptuelle.pdf"
assert len(PdfReader(compiled).pages) == 1, "The conceptual note must be exactly one page."
shutil.copy2(compiled, output)
print(output)
