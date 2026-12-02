from pathlib import Path
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.colors import HexColor
from reportlab.lib.pagesizes import A4
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from pypdf import PdfReader

root = Path(__file__).resolve().parents[1]
out = root / "output" / "pdf" / "note-conceptuelle.pdf"
out.parent.mkdir(parents=True, exist_ok=True)
pdfmetrics.registerFont(TTFont("Note", "C:/Windows/Fonts/arial.ttf"))
pdfmetrics.registerFont(TTFont("NoteBold", "C:/Windows/Fonts/arialbd.ttf"))
body = ParagraphStyle("body", fontName="Note", fontSize=10.5, leading=15, textColor=HexColor("#26382e"), spaceAfter=10)
heading = ParagraphStyle("heading", parent=body, fontName="NoteBold", fontSize=11, spaceBefore=6, spaceAfter=4)
title = ParagraphStyle("title", parent=heading, fontSize=23, leading=28, textColor=HexColor("#18513c"))
small = ParagraphStyle("small", parent=body, fontSize=9, leading=13, textColor=HexColor("#54675e"))
story = [Paragraph("Réseau de médiathèques", title), Paragraph("PFE Challenge EMC / Sujet 4 / 2 décembre 2026", small), Spacer(1, 12)]
sections = [
("Pourquoi ce sujet",
 "J'ai choisi la médiathèque pour son domaine concret : une œuvre peut avoir plusieurs éditions et chaque exemplaire physique possède une localisation et un historique. Cette distinction permet de montrer la modélisation, les règles métier et un parcours de service complet dans un périmètre lisible."),
("Compréhension et découpage",
 "J'ai séparé le catalogue, les adhésions, la circulation des documents et les intégrations. Le catalogue forme le socle ; les formules définissent les durées et quotas ; les prêts et réservations portent sur des objets précis. Les cas ambigus sont tranchés dans un journal daté, avec les règles de retrait intersites et les trois jours de mise de côté."),
("Conception et architecture",
 "La pile respecte Symfony 7.4, PHP 8.2 et MySQL 8 avec Doctrine et migrations. Les entités valident leurs invariants et un service par cas d'usage gère les transactions. Les contrôleurs restent courts. Les clés étrangères, contraintes uniques et verrous protègent les références, l'attribution des copies et les quotas face aux demandes concurrentes. Les montants sont exprimés en centimes."),
("Ordre de développement et vérification",
 "J'ai commencé par un schéma documenté, puis les entités et leurs tests succès/échec, les prêts, les données de démonstration et le back-office. Les réservations et prolongations complètent ensuite le cycle de vie. Les tests unitaires sont complétés par MySQL et des parcours navigateur ; les migrations sont vérifiées en aller-retour. Les commits ciblés sont conservés et poussés sur main au fil du travail."),
("Place de l'IA",
 "Le développement est assisté par Codex. J'ai fixé les règles de simplicité, demandé des étapes vérifiées et rappelé les exigences de l'archive, notamment les pushes GitHub. L'IA accélère l'écriture et les tests ; ses résultats sont contrôlés par l'exécution. Les tests ont notamment révélé un problème d'espaces Unicode et une différence entre objets DateTime et DateTimeImmutable dans les vues."),
("Avec une semaine de plus",
 "Je renforcerais l'audit des permissions et de la concurrence, l'accessibilité et l'ergonomie des formulaires. J'ajouterais un historique détaillé des transferts, des notifications de disponibilité et un suivi des règlements des pénalités. Les hypothèses resteraient explicites et les scénarios critiques mesurables, plutôt que d'accumuler des fonctionnalités sans vérification.")
]
for label, text in sections:
    story.extend([Paragraph(label, heading), Paragraph(text, body)])
story.extend([Spacer(1, 6), Paragraph("Dépôt : github.com/UssamaRei/emc-mediatheque", small)])
SimpleDocTemplate(str(out), pagesize=A4, leftMargin=45, rightMargin=45, topMargin=36, bottomMargin=32,
                  title="Note conceptuelle - PFE EMC - Médiathèques", author="Candidat PFE EMC").build(story)
assert len(PdfReader(out).pages) == 1, "The conceptual note must be exactly one page."
print(out)
