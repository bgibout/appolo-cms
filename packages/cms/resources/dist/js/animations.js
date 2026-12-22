// Animations au défilement (Configuration › Apparence › Animer les titres et les images). Chaque élément garde son
// affichage normal dans la feuille de style : l'animation part d'un état de départ, puis s'efface. Rien sans JavaScript,
// à l'impression, ni quand l'appareil demande moins d'animations (le script n'est alors pas chargé).
(() => {
    const racine = document.documentElement;
    if (!racine.classList.contains('anime') || !('IntersectionObserver' in window) || !Element.prototype.animate) { racine.classList.remove('anime'); return; }

    const COURBE = 'cubic-bezier(.2, .65, .3, 1)';
    const etroit = matchMedia('(max-width: 900px)').matches;
    const attente = new Map(); // élément surveillé → animations en pause
    const toutes = new Set();

    const oeil = new IntersectionObserver((entrees) => {
        for (const e of entrees) {
            // Déjà dépassé (ancre, retour en arrière) : on montre aussi.
            if (e.isIntersecting || e.boundingClientRect.bottom < 0) lancer(e.target);
        }
    }, { rootMargin: '0px 0px -10% 0px' });

    const lancer = (cible) => {
        (attente.get(cible) || []).forEach((a) => a.play());
        attente.delete(cible);
        oeil.unobserve(cible);
    };

    const preparer = (el, depart, { delai = 0, duree = 750, cible = el, pseudo, courbe = COURBE, fin } = {}) => {
        const a = el.animate(depart, { delay: delai, duration: duree, easing: courbe, fill: 'backwards', pseudoElement: pseudo });
        a.pause();
        toutes.add(a);
        a.finished.then(() => { toutes.delete(a); fin && fin(); }, () => {});
        if (!attente.has(cible)) { attente.set(cible, []); oeil.observe(cible); }
        attente.get(cible).push(a);
    };

    // Seulement dans les blocs de page, sauf ceux réglés « Sans animation ».
    const tous = (sel, dans = document) => [...dans.querySelectorAll(sel)].filter((el) => !el.closest('.sans-anim, .article-corps, dialog'));
    const FONDU = [{ opacity: 0 }, {}];
    const MONTE = [{ opacity: 0, transform: 'translateY(75px)' }, {}];

    // Mots d'un titre, révélés l'un après l'autre depuis le bas de leur ligne.
    const mots = (titre) => {
        const avant = titre.innerHTML;
        const textes = [];
        const marche = document.createTreeWalker(titre, NodeFilter.SHOW_TEXT);
        while (marche.nextNode()) textes.push(marche.currentNode);
        const spans = [];
        for (const t of textes) {
            const morceaux = document.createDocumentFragment();
            for (const m of t.data.split(/([ \n]+)/)) {
                if (!m.trim()) { morceaux.append(m); continue; }
                const boite = document.createElement('span'), mot = document.createElement('span');
                boite.className = 'mot';
                mot.textContent = m;
                boite.append(mot);
                morceaux.append(boite);
                spans.push(mot);
            }
            t.replaceWith(morceaux);
        }
        spans.forEach((mot, i) => preparer(mot, [{ transform: 'translateY(115%)' }, {}], {
            delai: i * 60, duree: 900, cible: titre, fin: i === spans.length - 1 ? () => { titre.innerHTML = avant; } : null,
        }));
    };

    // Haut de page : texte qui monte, photo qui se déploie, puis surlignage des mots mis en valeur.
    for (const hero of tous('.hero.photo-moitie')) {
        const texte = hero.querySelector('.grid > div');
        if (texte) preparer(texte, MONTE, { delai: 200, duree: 850, cible: hero });
        const photo = hero.querySelector('.visuel');
        if (photo && photo.offsetParent) {
            preparer(photo, [{ opacity: 0, transform: 'translateY(250px) rotate(25deg)' }, { opacity: 1, offset: .35 }, {}], { duree: 1300, cible: hero });
        }
        hero.querySelectorAll('h1 .emphase').forEach((em, i) => preparer(em, [{ backgroundSize: '0% 100%' }, { backgroundSize: '100% 100%' }], { delai: 1500 + i * 250, duree: 900, cible: hero, courbe: 'cubic-bezier(.15, .75, .4, 1)' }));
    }
    tous('.hero:not(.photo-moitie) h1').forEach((h) => { if (!h.querySelector('.emphase')) mots(h); });
    tous('.hero.sans-visuel .lede').forEach((p) => preparer(p, FONDU, { delai: 350 }));

    // Titres des blocs : mot à mot ; avec des mots mis en valeur, fondu puis trait dessiné.
    for (const h of tous('main .sec:not(.hero) :is(.sec-head, .split, .col, .cta-ligne, .cta-band, .cta-sobre, .form-wrap) h2, main h2.titre-bloc')) {
        const ems = h.querySelectorAll('.emphase');
        if (!ems.length) { mots(h); continue; }
        preparer(h, FONDU);
        ems.forEach((em, i) => {
            if (getComputedStyle(em, '::after').content !== 'none') preparer(em, [{ clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0 0 0)' }], { delai: 300 + i * 300, duree: 1800, cible: h, pseudo: '::after', courbe: 'ease-in-out' });
        });
    }
    tous('.sec.d .prose.c > h2:only-child').forEach((h) => {
        if (getComputedStyle(h, '::after').content !== 'none') preparer(h, [{ transform: 'scaleX(0)' }, {}], { delai: 400, duree: 900, pseudo: '::after' });
    });

    // Textes.
    tous('main .sec:not(.hero) :is(.split .lede, .split .cta, .sec-head p, .form-wrap > div:first-child > :not(h2))').forEach((el) => preparer(el, FONDU, { delai: 150 }));
    tous('main .bloc-texte .prose > :not(h2.titre-bloc)').slice(0, 12).forEach((el) => preparer(el, FONDU, { delai: 100 }));
    tous('.cols').forEach((c) => c.querySelectorAll(':scope > .col > :is(.prose, .lede, .pictos, .checks)').forEach((el, i) => preparer(el, MONTE, { delai: 150 + i * 100 })));
    tous('.cta-ligne > :last-child, .cta-ligne p').forEach((el) => preparer(el, FONDU, { delai: 300 }));

    // Photos : dévoilées depuis leur côté dans un texte avec visuel, agrandies ailleurs.
    for (const photo of tous('.split > .photo-cadre')) {
        const img = getComputedStyle(photo).display === 'contents' ? photo.firstElementChild : photo;
        if (!img) continue;
        const gauche = photo.parentElement.classList.contains('rev');
        preparer(img, etroit ? MONTE : [
            { clipPath: gauche ? 'inset(0 100% 0 0)' : 'inset(0 0 0 100%)', transform: 'translateX(' + (gauche ? -120 : 120) + 'px)' },
            { clipPath: 'inset(0 0 0 0)', transform: 'none' },
        ], { duree: 1200, cible: photo.parentElement });
    }
    tous('.avec-point, .gal figure, .rangees figure').forEach((el) => preparer(el, [{ opacity: 0, transform: 'scale(.75)' }, {}], { duree: 900 }));

    // Suites d'éléments : l'un après l'autre.
    const suite = (sel, depart, pas) => tous(sel).forEach((el) => preparer(el, depart, { delai: etroit ? 0 : [...el.parentElement.children].indexOf(el) % 4 * pas }));
    suite('.liens-texte > .lt', MONTE, 150);
    suite('.cards > .card, .guides > .gcard, .plans > .plan', MONTE, 120);
    tous('.numeros > li').forEach((li) => preparer(li, [{ opacity: 0, transform: 'translateX(-30px)' }, {}], { delai: 100 }));
    const pied = document.querySelector('.site-f .in');
    if (pied) [...pied.children].forEach((el, i) => { if (!el.matches('.legal')) preparer(el, MONTE, { delai: i * 150, cible: pied }); });

    racine.classList.add('pret');

    // Clavier et impression : jamais un contenu masqué.
    document.addEventListener('focusin', (e) => { for (const cible of [...attente.keys()]) if (cible.contains(e.target)) lancer(cible); });
    addEventListener('beforeprint', () => { [...attente.keys()].forEach(lancer); [...toutes].forEach((a) => a.finish()); });
    // Bas de page atteint : tout ce qui reste à l'écran se montre.
    addEventListener('scroll', () => { if (innerHeight + scrollY >= racine.scrollHeight - 4) [...attente.keys()].forEach(lancer); }, { passive: true });

    // Parallaxe : photos de fond et photo du haut de page, un peu plus lentes que la page.
    const plans = tous('.sec:not(.hero) > .fp > img, .hero.photo-moitie .visuel > img').map((img) => [img, img.parentElement]);
    if (!plans.length || etroit) return;
    let demande = false;
    const placer = () => {
        demande = false;
        for (const [img, cadre] of plans) {
            const r = cadre.getBoundingClientRect();
            if (r.bottom < 0 || r.top > innerHeight) continue;
            const p = Math.max(-1, Math.min(1, (r.top + r.height / 2 - innerHeight / 2) / (innerHeight / 2 + r.height / 2)));
            img.style.translate = '0 ' + (-p * 9).toFixed(2) + '%';
        }
    };
    addEventListener('scroll', () => { if (!demande) { demande = true; requestAnimationFrame(placer); } }, { passive: true });
    addEventListener('resize', placer);
    placer();
})();
