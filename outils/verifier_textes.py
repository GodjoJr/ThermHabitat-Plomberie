#!/usr/bin/env python3
"""Contrôle les textes du site : typographie, longueurs SEO, doublons, orthographe (aspell, en local).

Usage : python3 outils/verifier_textes.py docs/contenus/textes-du-site.md [--corriger]
"""
import pathlib, re, subprocess, sys

NB = "\u00a0"
CONNUS = set("ThermHabitat Clermont Ferrand Beaumont Dôme Cournon Auvergne Chamalières Royat Ceyrat Romagnat Aubière Lempdes Gerzat Issoire Riom Puys Insee WC SEO TTC JPEG PNG WebP Mo mail déboucheurs fioul Blanzat Cébazat Durtol Pérignat Sarliève plain d'Auvergne week end".split())
# Mots de l'adresse privée, un par ligne, dans un fichier local jamais versionné
_f = pathlib.Path(__file__).resolve().parent.parent / ".adresse-privee"
PRIVE = "|".join(re.escape(m) for m in _f.read_text(encoding="utf-8").split()) if _f.exists() else ""

def typographie(t):
    lignes = []
    for l in t.split("\n"):
        if "`" not in l:
            l = re.sub(r"(?<=\w)'(?=\w)", "’", l)
            l = re.sub(r" ([:;?!»€%])", NB + r"\1", l)
            l = l.replace("« ", "«" + NB)
        lignes.append(l)
    return "\n".join(lignes)

def main():
    chemin = sys.argv[1]
    texte = open(chemin, encoding="utf-8").read()
    if "--corriger" in sys.argv:
        texte = typographie(texte)
        open(chemin, "w", encoding="utf-8").write(texte)
    erreurs = []
    if typographie(texte) != texte:
        erreurs.append("typographie : relancer avec --corriger")
    for n, l in enumerate(texte.split("\n"), 1):
        if re.search(r"\S  +\S", l): erreurs.append(f"l.{n} : double espace")
        if re.search(r"\b(?!nous\b)(\w+) \1\b", l, re.I): erreurs.append(f"l.{n} : mot répété : {l[:70]}")
        if re.search(r"(?:^|[.!?»] |\*\*)(?:Etat|Evier|Evit|Economi|Energie|A [a-z])", l): erreurs.append(f"l.{n} : majuscule sans accent")
        if PRIVE and re.search(PRIVE, l, re.I): erreurs.append(f"l.{n} : adresse privée dans un fichier public")
    for nom, maxi in (("Titre SEO", 60), ("Description SEO", 155)):
        vals = re.findall(rf"^- {nom}\s: (.+)$", texte, re.M)
        for v in vals:
            if len(v) > maxi: erreurs.append(f"{nom} trop long ({len(v)}) : {v}")
        if len(vals) != len(set(vals)): erreurs.append(f"{nom} en double")
        if not vals:
            continue
        print(f"{nom} : {len(vals)}, de {min(map(len, vals))} à {max(map(len, vals))} caractères")
    for bloc in re.split(r"^## ", texte, flags=re.M):
        if bloc.startswith("Ville"):
            corps = [l for l in bloc.split("\n")[1:] if not l.startswith("- ") and not l.startswith("Source")]
            mots = len(re.findall(r"[\w’-]+", " ".join(corps)))
            print(f"{bloc.splitlines()[0]} : {mots} mots")
            if mots < 200: erreurs.append(f"{bloc.splitlines()[0]} : moins de 200 mots")
    propre = re.sub(r"`[^`]*`|\{[^}]*\}", " ", texte).replace("’", "'").replace(NB, " ")
    propre = re.sub(r"(?<=\w)-(?=\w)", " ", propre)
    mots = subprocess.run(["aspell", "--lang=fr", "--encoding=utf-8", "list"], input=propre, capture_output=True, text=True, check=True).stdout.split()
    inconnus = sorted(set(mots) - CONNUS)
    if inconnus: erreurs.append("orthographe à vérifier : " + ", ".join(inconnus))
    print(f"À confirmer : {texte.count('[À CONFIRMER]') - 1}")
    print("\n".join(erreurs) if erreurs else "Aucune erreur détectée")
    return bool(erreurs)

sys.exit(main())
