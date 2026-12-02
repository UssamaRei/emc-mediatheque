from pathlib import Path
import json
import re
import subprocess
import zipfile

root = Path(__file__).resolve().parents[1]
session = Path("C:/Users/pc/.codex/sessions/2026/12/02/rollout-2026-12-02T18-54-39-01a2381b-db8b-76d0-9230-4920dbf43f8c.jsonl")
messages = []
started = False
for line in session.read_text(encoding="utf-8").splitlines():
    row = json.loads(line)
    if row.get("type") != "response_item":
        continue
    event = row.get("payload", {})
    kind = event.get("role")
    if event.get("type") != "message" or kind not in ("user", "assistant") or event.get("channel") not in (None, "final", "commentary"):
        continue
    text = "\n".join(part.get("text", "") for part in event.get("content", []) if part.get("type") in ("input_text", "output_text"))
    if not isinstance(text, str):
        continue
    if "## Style" in text or "okey do this project" in text:
        started = True
    if started:
        messages.append(("Utilisateur" if kind == "user" else "Assistant", text))
conversation = "\n\n".join("## " + who + "\n\n" + text for who, text in messages)
conversation = re.sub(r"SINA\s+Oussama", "[nom retiré]", conversation, flags=re.I)
conversation = re.sub(r"[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}", "[email retiré]", conversation, flags=re.I)
conversation = re.sub(r"C:[\\/]+Users[\\/]+[^\\/\s]+", "[profil local]", conversation, flags=re.I)
for env in root.glob(".env*.local"):
    for line in env.read_text(encoding="utf-8-sig").splitlines():
        key, _, value = line.partition("=")
        if key in ("APP_SECRET", "DB_PASSWORD", "DEMO_PASSWORD") and len(value) >= 8:
            conversation = conversation.replace(value, "[secret retiré]")
conversation = re.sub(r"(?:gh[pousr]_|github_pat_|sk-proj-)[A-Za-z0-9_-]{20,}", "[secret retiré]", conversation)
readme = """# Traces d'usage IA - PFE EMC

Outil : Codex, utilisé pour le découpage, le code Symfony, les tests, Git, Docker et la documentation.
conversation.md contient les messages visibles utilisateur/assistant à partir du début du développement.
Les instructions internes, raisonnements privés, appels d'outils bruts et données de connexion sont exclus.
Les emails et chemins de profil local sont retirés. Cette archive est locale et n'est pas publiée dans le dépôt.
Les commandes et résultats vérifiables sont complétés par le journal de décisions, les règles de projet, l'historique Git sans emails et le dernier bilan des tests.

## Trois enseignements
1. Gain de temps : génération du socle, des jeux de données et des tests de cas limites ; vérification par exécution plutôt que par simple lecture.
2. Erreur de l'IA : le push GitHub a été omis au départ ; le candidat l'a signalé et a choisi le compte correct entre deux connexions disponibles. Le workflow conserve désormais les pushes réguliers.
3. Détection/correction : les tests ont révélé l'espace Unicode non retiré et le DateTime renvoyé par Twig incompatible avec un paramètre DateTimeImmutable. Les validations et le type de lecture ont été corrigés, puis les tests relancés.
"""
history = subprocess.check_output(["git", "log", "--date=iso-strict", "--format=%h %ad %s"], cwd=root, text=True)
out = root / "output" / "ai" / "traces-ia.zip"
out.parent.mkdir(parents=True, exist_ok=True)
assert messages, "No visible conversation messages found."
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as archive:
    archive.writestr("LISEZMOI.md", readme)
    archive.writestr("conversation.md", conversation)
    archive.writestr("historique-git.txt", history)
    for name in ("AGENTS.md", "docs/DECISIONS.md"):
        archive.write(root / name, Path(name).name)
    tests = root / "var" / "final-tests.txt"
    if tests.exists():
        summary = tests.read_text(encoding="utf-8", errors="replace")
        archive.writestr("tests.txt", re.sub(r"C:[\\/]+Users[\\/]+[^\\/\s]+", "[profil local]", summary))
print(f"Exported {len(messages)} visible messages to {out}")
