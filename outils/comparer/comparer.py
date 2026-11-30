#!/usr/bin/env python3
"""Compare deux sites page par page (migration vers APPOLO CMS) : captures pleine page en ordinateur et en mobile,
ancien site contre nouveau, puis rapport HTML des écarts trié du plus grand au plus petit.

Les adresses viennent du sitemap de l'ancien site (et de celui du nouveau, pour signaler les pages qui manquent
d'un côté ou de l'autre), ou d'un fichier --chemins (une adresse par ligne).

Deux mesures par page :
- écart brut : part des pixels qui diffèrent, page contre page ;
- écart aligné : même mesure, bande de 64 px par bande, chaque bande du nouveau site comparée à la bande la plus
  proche de l'ancien à quelques centaines de pixels près. Un bloc un peu plus haut décale toute la suite de la page :
  l'écart brut explose, l'écart aligné reste petit. C'est lui qui décide (--tolerance).

Lancé par lancer.sh dans l'image Docker de l'outil (Chromium de Playwright, Pillow). Rien n'est écrit sur les sites.
"""

import argparse
import html
import json
import re
import sys
import time
import urllib.parse
import urllib.request
from pathlib import Path

from PIL import Image, ImageChops, ImageFilter
from playwright.sync_api import sync_playwright

FORMATS = {
    "ordinateur": {"viewport": {"width": 1440, "height": 900}, "is_mobile": False, "has_touch": False},
    "mobile": {"viewport": {"width": 390, "height": 844}, "is_mobile": True, "has_touch": True, "device_scale_factor": 1},
}

# Animations, transitions et curseur clignotant coupés : deux captures du même site doivent être identiques.
CALME = """*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important;scroll-behavior:auto!important}"""

BANDE = 64


def sitemap(base: str) -> list[str]:
    """Chemins du sitemap (index de sitemaps suivi), dans l'ordre, sans doublon."""
    if Path("/.dockerenv").exists():  # même règle que pour Chromium : localhost, c'est le poste
        base = re.sub(r"//(localhost|127\.0\.0\.1)([:/]|$)", r"//host.docker.internal\2", base)
    vus, chemins, a_lire = set(), [], [base.rstrip("/") + "/sitemap.xml"]
    while a_lire:
        url = a_lire.pop(0)
        try:
            req = urllib.request.Request(url, headers={"User-Agent": "appolo-comparer"})
            xml = urllib.request.urlopen(req, timeout=30).read().decode("utf-8", "replace")
        except Exception as e:  # sitemap absent : liste vide, signalé au rapport
            print(f"Sitemap illisible : {url} ({e})", file=sys.stderr)
            continue
        locs = re.findall(r"<loc>\s*([^<\s]+)\s*</loc>", xml)
        if "<sitemapindex" in xml:
            a_lire += locs
            continue
        for loc in locs:
            p = urllib.parse.urlsplit(html.unescape(loc))
            chemin = (p.path or "/") + (("?" + p.query) if p.query else "")
            if chemin not in vus:
                vus.add(chemin)
                chemins.append(chemin)
    return chemins


def capturer(contexte, url: str, fichier: Path) -> dict:
    page = contexte.new_page()
    try:
        rep = page.goto(url, wait_until="networkidle", timeout=60000)
        page.add_style_tag(content=CALME)
        # Images chargées à l'approche : on descend la page doucement, puis on remonte.
        hauteur = page.evaluate("document.documentElement.scrollHeight")
        y = 0
        while y < hauteur:
            y += 600
            page.evaluate(f"window.scrollTo(0, {y})")
            page.wait_for_timeout(120)
            hauteur = page.evaluate("document.documentElement.scrollHeight")
        page.evaluate("window.scrollTo(0, 0)")
        try:
            page.wait_for_load_state("networkidle", timeout=10000)
        except Exception:
            pass
        page.evaluate("document.fonts && document.fonts.ready")
        page.wait_for_timeout(400)
        page.screenshot(path=str(fichier), full_page=True)
        return {"statut": rep.status if rep else None, "adresse_finale": page.url, "titre": page.title()}
    except Exception as e:
        return {"statut": None, "erreur": str(e).splitlines()[0][:300]}
    finally:
        page.close()


def masque(a: Image.Image, b: Image.Image, seuil: int) -> Image.Image:
    """Masque (mode L) des pixels qui diffèrent de plus de `seuil` sur au moins un canal."""
    diff = ImageChops.difference(a, b)
    r, g, bl = diff.split()
    m = ImageChops.lighter(ImageChops.lighter(r, g), bl)
    return m.point(lambda v: 255 if v > seuil else 0)


def compter(m: Image.Image) -> int:
    return m.histogram()[255]


def comparer(fa: Path, fb: Path, fdiff: Path, seuil: int) -> dict:
    a = Image.open(fa).convert("RGB")
    b = Image.open(fb).convert("RGB")
    largeur, hauteur = max(a.width, b.width), max(a.height, b.height)

    def cadre(img):
        fond = Image.new("RGB", (largeur, hauteur), (255, 255, 255))
        fond.paste(img, (0, 0))
        return fond

    ga, gb = cadre(a), cadre(b)
    brut = masque(ga, gb, seuil)
    total = largeur * hauteur

    # Écart aligné, sur des images réduites de moitié (assez fin pour un écart de mise en page, quatre fois plus vite).
    # Léger flou : un texte décalé d'un pixel ou lissé autrement ne compte pas comme un écart.
    pa = ga.resize((largeur // 2, hauteur // 2)).filter(ImageFilter.GaussianBlur(0.8))
    pb = gb.resize((largeur // 2, hauteur // 2)).filter(ImageFilter.GaussianBlur(0.8))
    bande = BANDE // 2
    marge = min(400, abs(a.height - b.height) // 2 + bande * 2)
    aligne = 0
    for y in range(0, pb.height, bande):
        hb = min(bande, pb.height - y)
        morceau = pb.crop((0, y, pb.width, y + hb))
        def essai(d):
            ya = y + d
            if ya < 0 or ya + hb > pa.height:
                return None
            return compter(masque(pa.crop((0, ya, pa.width, ya + hb)), morceau, seuil))

        # Recherche grossière (pas de 4, soit 8 px réels), puis fine autour du meilleur décalage.
        meilleur, best_d = None, 0
        for d in [0] + [x for x in range(-marge, marge + 1, 4) if x]:
            n = essai(d)
            if n is not None and (meilleur is None or n < meilleur):
                meilleur, best_d = n, d
                if n == 0:
                    break
        if meilleur:
            for d in range(best_d - 3, best_d + 4):
                n = essai(d)
                if n is not None and n < meilleur:
                    meilleur = n
        aligne += meilleur if meilleur is not None else pb.width * hb

    # Image des écarts : le nouveau site pâli, les pixels qui diffèrent en rouge.
    pale = Image.blend(gb, Image.new("RGB", gb.size, (255, 255, 255)), 0.7)
    rouge = Image.new("RGB", gb.size, (230, 27, 72))
    Image.composite(rouge, pale, brut).save(fdiff, optimize=True)

    return {
        "ecart_brut": round(100 * compter(brut) / total, 2),
        "ecart_aligne": round(100 * aligne / (pb.width * pb.height), 2),
        "hauteur_ancien": a.height,
        "hauteur_nouveau": b.height,
    }


def rapport(sortie: Path, lignes: list[dict], args, manquants: dict, duree: float) -> None:
    def cellule(l):
        if l.get("verdict") == "erreur":
            return f'<span class="ko">erreur</span>'
        return f'<span class="{ "ok" if l["verdict"] == "ok" else "ko"}">{l["ecart_aligne"]:.2f} %</span>'

    lignes = sorted(lignes, key=lambda l: (l.get("verdict") != "erreur", -(l.get("ecart_aligne") or 0)))
    nb_ko = sum(1 for l in lignes if l.get("verdict") != "ok")
    corps = []
    for l in lignes:
        base = f'captures/{l["id"]}'
        details = []
        for cote in ("ancien", "nouveau"):
            info = l[cote]
            if info.get("erreur"):
                details.append(f'{cote} : {html.escape(info["erreur"])}')
            elif info.get("statut") != 200:
                details.append(f'{cote} : HTTP {info.get("statut")}')
            if info.get("adresse_finale") and urllib.parse.urlsplit(info["adresse_finale"]).path != urllib.parse.urlsplit(l["chemin"]).path:
                details.append(f'{cote} redirigé vers {html.escape(urllib.parse.urlsplit(info["adresse_finale"]).path)}')
        if l["ancien"].get("titre") != l["nouveau"].get("titre"):
            details.append(f'titre : « {html.escape(l["ancien"].get("titre") or "")} » → « {html.escape(l["nouveau"].get("titre") or "")} »')
        hauteurs = f'{l.get("hauteur_ancien", "?")} → {l.get("hauteur_nouveau", "?")} px'
        images = "" if l.get("verdict") == "erreur" else (
            f'<a href="{base}-ancien.png">ancien</a> · <a href="{base}-nouveau.png">nouveau</a> · <a href="{base}-ecarts.png">écarts</a>'
            f'<div class="vignettes"><a href="{base}-ancien.png"><img loading="lazy" src="{base}-ancien.png" alt=""></a>'
            f'<a href="{base}-nouveau.png"><img loading="lazy" src="{base}-nouveau.png" alt=""></a>'
            f'<a href="{base}-ecarts.png"><img loading="lazy" src="{base}-ecarts.png" alt=""></a></div>')
        corps.append(
            f'<tr><td><a href="{html.escape(args.nouveau.rstrip("/") + l["chemin"])}">{html.escape(l["chemin"])}</a></td><td>{l["format"]}</td>'
            f'<td class="n">{cellule(l)}</td><td class="n">{l.get("ecart_brut", "–")} %</td><td class="n">{hauteurs}</td>'
            f'<td>{"<br>".join(details)}{images}</td></tr>')
    manque = "".join(f'<li>{html.escape(c)} : {html.escape(m)}</li>' for c, m in manquants.items())
    page = f"""<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Comparaison des sites</title><style>
:root{{--fond:#f6f7f9;--carte:#fff;--texte:#111318;--doux:#5b6070;--ligne:#e3e5ea;--ok:#15803d;--ko:#c8103b}}
@media (prefers-color-scheme:dark){{:root{{--fond:#111318;--carte:#1a1d24;--texte:#eef0f4;--doux:#9aa0ad;--ligne:#2a2e37;--ok:#4ade80;--ko:#fb7185}}}}
body{{margin:0;font:14px/1.45 system-ui,sans-serif;background:var(--fond);color:var(--texte)}}main{{max-width:1200px;margin:0 auto;padding:24px 16px}}
h1{{font-size:22px;margin:0 0 4px}}p{{color:var(--doux);margin:4px 0}}table{{width:100%;border-collapse:collapse;background:var(--carte);margin-top:16px}}
th,td{{text-align:left;padding:8px;border-bottom:1px solid var(--ligne);vertical-align:top}}th{{color:var(--doux);font-weight:500}}td.n{{white-space:nowrap;text-align:right}}
.ok{{color:var(--ok);font-weight:600}}.ko{{color:var(--ko);font-weight:600}}a{{color:inherit}}
.vignettes{{display:flex;gap:6px;margin-top:6px}}.vignettes img{{width:120px;height:90px;object-fit:cover;object-position:top;border:1px solid var(--ligne)}}
.tableau{{overflow-x:auto}}</style></head><body><main>
<h1>Comparaison des sites</h1>
<p>Ancien : <b>{html.escape(args.ancien)}</b> · nouveau : <b>{html.escape(args.nouveau)}</b> · {len(lignes)} capture(s) en {round(duree)} s, le {time.strftime('%d/%m/%Y à %H:%M')}.</p>
<p>Tolérance : écart aligné de {args.tolerance} % (seuil de couleur {args.seuil}). <b class="{'ko' if nb_ko else 'ok'}">{nb_ko} au-dessus</b>, {len(lignes) - nb_ko} dans la tolérance.</p>
{f'<p>Pages présentes d’un seul côté :</p><ul>{manque}</ul>' if manque else ''}
<div class="tableau"><table><thead><tr><th>Page</th><th>Format</th><th>Écart aligné</th><th>Écart brut</th><th>Hauteur</th><th>Détails</th></tr></thead>
<tbody>{''.join(corps)}</tbody></table></div></main></body></html>"""
    (sortie / "rapport.html").write_text(page, encoding="utf-8")


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--ancien", required=True, help="adresse de l'ancien site (https://www.irisplay.fr)")
    p.add_argument("--nouveau", required=True, help="adresse du nouveau site")
    p.add_argument("--sortie", required=True, help="dossier du rapport (vidé des anciennes captures)")
    p.add_argument("--chemins", help="fichier d'adresses (une par ligne) au lieu des sitemaps")
    p.add_argument("--formats", default="ordinateur,mobile")
    p.add_argument("--tolerance", type=float, default=2.0, help="écart aligné admis, en %% des pixels (2)")
    p.add_argument("--seuil", type=int, default=32, help="différence de couleur ignorée sur un canal, 0 à 255 (32)")
    p.add_argument("--limite", type=int, default=0, help="nombre maximal de pages (0 : toutes)")
    p.add_argument("--ancien-ip", help="adresse IP où joindre l'ancien site (même nom de domaine que le nouveau, après une bascule)")
    p.add_argument("--nouveau-ip", help="adresse IP où joindre le nouveau site")
    args = p.parse_args()

    debut = time.time()
    sortie = Path(args.sortie)
    (sortie / "captures").mkdir(parents=True, exist_ok=True)
    for vieux in (sortie / "captures").glob("*.png"):
        vieux.unlink()

    manquants = {}
    if (args.ancien_ip or args.nouveau_ip) and not args.chemins:
        print("Avec --ancien-ip ou --nouveau-ip, donner la liste des adresses (--chemins) : le sitemap est lu par le DNS public.", file=sys.stderr)
        return 2
    if args.chemins:
        chemins = [l.strip() for l in Path(args.chemins).read_text().splitlines() if l.strip() and not l.startswith("#")]
    else:
        chemins = sitemap(args.ancien)
        nouveaux = sitemap(args.nouveau)
        for c in chemins:
            if c not in nouveaux:
                manquants[c] = "dans le sitemap de l’ancien site seulement"
        for c in nouveaux:
            if c not in chemins:
                manquants[c] = "dans le sitemap du nouveau site seulement"
        if not chemins:
            print("Aucune adresse : sitemap de l'ancien site vide ou illisible (utiliser --chemins).", file=sys.stderr)
            return 2
    if args.limite:
        chemins = chemins[: args.limite]

    lignes = []
    with sync_playwright() as pw:
        # Un site local (localhost) tourne sur le poste, pas dans le conteneur : Chromium y envoie ces noms.
        # Un même nom de domaine des deux côtés (après une bascule) : un navigateur par côté, chacun envoyé sur son serveur.
        def lancer(base, ip):
            regles = ["MAP localhost host.docker.internal", "MAP 127.0.0.1 host.docker.internal"] if Path("/.dockerenv").exists() else []
            if ip:
                regles.append(f"MAP {urllib.parse.urlsplit(base).hostname} {ip}")
            return pw.chromium.launch(args=[f"--host-resolver-rules={', '.join(regles)}"] if regles else [])

        navs = {"ancien": lancer(args.ancien, args.ancien_ip), "nouveau": lancer(args.nouveau, args.nouveau_ip)}
        for nom in args.formats.split(","):
            reglages = FORMATS[nom]
            contextes = {cote: navs[cote].new_context(**reglages, reduced_motion="reduce", locale="fr-FR", ignore_https_errors=True,
                                                      user_agent=None) for cote in ("ancien", "nouveau")}
            for i, chemin in enumerate(chemins):
                ident = f'{nom}-{i:03d}-' + (re.sub(r"[^a-z0-9]+", "-", chemin.lower()).strip("-") or "accueil")[:60]
                ligne = {"id": ident, "chemin": chemin, "format": nom}
                for cote, base in (("ancien", args.ancien), ("nouveau", args.nouveau)):
                    ligne[cote] = capturer(contextes[cote], base.rstrip("/") + chemin, sortie / "captures" / f"{ident}-{cote}.png")
                if ligne["ancien"].get("erreur") or ligne["nouveau"].get("erreur"):
                    ligne["verdict"] = "erreur"
                else:
                    ligne.update(comparer(sortie / "captures" / f"{ident}-ancien.png", sortie / "captures" / f"{ident}-nouveau.png",
                                          sortie / "captures" / f"{ident}-ecarts.png", args.seuil))
                    ecart_statut = ligne["ancien"].get("statut") != ligne["nouveau"].get("statut")
                    ligne["verdict"] = "ecart" if ecart_statut or ligne["ecart_aligne"] > args.tolerance else "ok"
                print(f'{nom:10} {chemin:50} {ligne["verdict"]:7} {ligne.get("ecart_aligne", "–")}', flush=True)
                lignes.append(ligne)
            for c in contextes.values():
                c.close()
        for n in navs.values():
            n.close()

    (sortie / "resultats.json").write_text(json.dumps({"ancien": args.ancien, "nouveau": args.nouveau, "tolerance": args.tolerance,
                                                       "seuil": args.seuil, "manquants": manquants, "pages": lignes},
                                                      ensure_ascii=False, indent=2), encoding="utf-8")
    rapport(sortie, lignes, args, manquants, time.time() - debut)
    hors = sum(1 for l in lignes if l["verdict"] != "ok")
    print(f"Rapport : {sortie / 'rapport.html'} — {hors} capture(s) au-dessus de la tolérance sur {len(lignes)}.")
    return 1 if hors else 0


if __name__ == "__main__":
    sys.exit(main())
