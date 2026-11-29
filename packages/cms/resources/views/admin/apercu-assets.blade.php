{{-- Aperçu en direct de l'éditeur (lot L3) : composants Alpine et styles, injectés dans l'admin par CmsPanelProvider. --}}
<style>
    [x-cloak] { display: none !important; }
    :root { --cms-cote: min(46vw, 820px); }
    .cms-apercu-cadre { position: relative; overflow: hidden; border-radius: 10px; background: #fff; max-height: 420px; }
    .cms-apercu-cadre.coupe { -webkit-mask-image: linear-gradient(#000 82%, transparent); mask-image: linear-gradient(#000 82%, transparent); }
    .cms-apercu-cadre iframe { display: block; border: 0; transform-origin: 0 0; pointer-events: none; background: #fff; }
    .cms-apercu-modale { position: sticky; top: 0; }
    .cms-apercu-modale .cms-apercu-cadre { max-height: 75vh; overflow-y: auto; border: 1px solid rgb(0 0 0 / .1); }
    .cms-apercu-titre { display: flex; justify-content: space-between; font-size: 13px; color: #6b7280; margin-bottom: 6px; }
    .cms-apercu-etat { font-size: 12px; color: #9ca3af; }
    .cms-cote { position: fixed; top: 0; right: 0; bottom: 0; width: var(--cms-cote); z-index: 25; display: flex; flex-direction: column; background: #f3f4f6; border-left: 1px solid #e5e7eb; }
    .dark .cms-cote { background: #18181b; border-color: #27272a; color: #e4e4e7; }
    .cms-cote-barre { display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
    .dark .cms-cote-barre { border-color: #27272a; }
    .cms-cote-largeurs { display: flex; gap: 4px; margin-left: auto; }
    .cms-cote-largeurs button { font-size: 12.5px; padding: 4px 10px; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; color: #111827; }
    .cms-cote-largeurs button[aria-pressed="true"] { background: #111827; border-color: #111827; color: #fff; }
    .cms-cote-fermer { font-size: 22px; line-height: 1; padding: 0 6px; }
    .cms-cote-zone { flex: 1; overflow: hidden; display: flex; justify-content: center; }
    .cms-cote-zone iframe { flex: none; border: 0; background: #fff; transform-origin: top center; box-shadow: 0 0 0 1px rgb(0 0 0 / .08); }
    body.cms-cote-ouvert .fi-main-ctn { padding-right: var(--cms-cote); }
    /* Fenêtre de saisie d'un bloc avec le panneau ouvert : les fenêtres tiennent à gauche, le panneau reste visible
       au premier plan et montre le bloc en cours (signalé), d'où l'aperçu de la fenêtre masqué. */
    body.cms-cote-ouvert:has(.cms-bloc-grille) .cms-cote { z-index: 45; }
    body.cms-cote-ouvert:has(.cms-bloc-grille) .fi-modal-window-ctn { padding-right: calc(var(--cms-cote) + 16px); }
    body.cms-cote-ouvert .cms-bloc-grille > .fi-grid { display: block !important; }
    body.cms-cote-ouvert .cms-bloc-grille .fi-grid-col:has(> .fi-sc-component > .cms-apercu-modale) { display: none; }
    @media (max-width: 1100px) {
        :root { --cms-cote: 100vw; }
        body.cms-cote-ouvert .fi-main-ctn { padding-right: 0; }
        body.cms-cote-ouvert:has(.cms-bloc-grille) .cms-cote { z-index: 25; }
        body.cms-cote-ouvert:has(.cms-bloc-grille) .fi-modal-window-ctn { padding-right: 16px; }
        body.cms-cote-ouvert .cms-bloc-grille > .fi-grid { display: grid !important; }
        body.cms-cote-ouvert .cms-bloc-grille .fi-grid-col:has(> .fi-sc-component > .cms-apercu-modale) { display: block; }
    }
</style>
<script>
(() => {
    // Ajuste une iframe rendue à `largeur` px à la place disponible (réduction), et sa hauteur à son contenu.
    const ajuster = (conteneur, cadre, largeur, hauteurMax) => {
        const doc = cadre.contentDocument;
        if (! doc || ! doc.documentElement || ! conteneur.clientWidth) return;
        const echelle = Math.min(1, conteneur.clientWidth / largeur);
        const hauteur = doc.documentElement.scrollHeight;
        cadre.style.width = largeur + 'px';
        cadre.style.height = hauteur + 'px';
        cadre.style.transform = 'scale(' + echelle + ')';
        const visible = hauteur * echelle;
        conteneur.style.height = (hauteurMax ? Math.min(visible, hauteurMax) : visible) + 'px';
        conteneur.classList.toggle('coupe', !! hauteurMax && visible > hauteurMax);
    };
    // Suit les changements de taille du contenu de l'iframe (images chargées plus tard, polices).
    const suivre = (cadre, rappel) => {
        cadre.addEventListener('load', () => {
            rappel();
            const doc = cadre.contentDocument;
            if (doc && doc.body && window.ResizeObserver) new ResizeObserver(rappel).observe(doc.body);
        });
    };

    // Appel Livewire borné dans le temps : une réponse perdue (fenêtre qui s'ouvre au même moment, réseau)
    // ne doit pas bloquer l'aperçu ; l'appelant réessaie au tour suivant.
    const borne = (promesse, ms = 4000) => Promise.race([
        promesse,
        new Promise((_, refus) => setTimeout(() => refus(new Error('délai dépassé')), ms)),
    ]);

    const enregistrer = () => {
        // Bloc replié de l'éditeur.
        Alpine.data('cmsApercuCadre', (largeur) => ({
            init() {
                const cadre = this.$refs.cadre;
                const rappel = () => ajuster(this.$el, cadre, largeur, 420);
                suivre(cadre, rappel);
                if (window.ResizeObserver) new ResizeObserver(rappel).observe(this.$el);
                if (cadre.contentDocument && cadre.contentDocument.readyState === 'complete') rappel();
            },
        }));

        // Fenêtre de saisie d'un bloc : aperçu redessiné après chaque modification, sans enregistrer.
        Alpine.data('cmsApercuModale', (type, chemin, niveau, largeur) => ({
            etat: '',
            // Déclarés ici pour rester propres à ce composant (sinon Alpine les range dans une portée parente).
            w: null, dernier: null, enCours: false, relancer: false, minuterie: null, veille: null,
            init() {
                this.w = this.$wire;
                this.dernier = null;
                const cadre = this.$refs.cadre;
                const rappel = () => ajuster(this.$el.querySelector('.cms-apercu-cadre'), cadre, largeur, null);
                suivre(cadre, rappel);
                if (window.ResizeObserver) new ResizeObserver(rappel).observe(this.$el);
                this.veille = setInterval(() => this.surveiller(), 250);
            },
            destroy() { clearInterval(this.veille); clearTimeout(this.minuterie); },
            surveiller() {
                if (! this.$el.offsetParent) { this.dernier = null; return; } // masqué : le panneau côte à côte suit la saisie
                let valeur;
                try { valeur = JSON.stringify(this.w.get(chemin)); } catch (e) { return; }
                if (valeur === undefined || valeur === this.dernier) return;
                const premier = this.dernier === null;
                this.dernier = valeur;
                this.etat = 'mise à jour…';
                clearTimeout(this.minuterie);
                this.minuterie = setTimeout(() => this.rafraichir(), premier ? 0 : 350);
            },
            async rafraichir() {
                if (this.enCours) { this.relancer = true; return; }
                this.enCours = true;
                try {
                    this.$refs.cadre.srcdoc = await borne(this.w.cmsApercuModale(type, niveau));
                    this.etat = 'à jour';
                } catch (e) {
                    this.etat = 'nouvel essai…';
                    this.dernier = null;
                }
                this.enCours = false;
                if (this.relancer) { this.relancer = false; this.rafraichir(); }
            },
        }));

        // Page entière à droite de l'éditeur, en trois largeurs.
        Alpine.data('cmsApercuPage', (largeur) => ({
            ouvert: false,
            // Déclarés ici pour rester propres à ce composant (sinon Alpine les range dans une portée parente).
            w: null, dernier: null, enCours: false, relancer: false, minuterie: null, veille: null,
            bloc: null, surRedim: null,
            etat: '',
            largeur: largeur,
            largeurs: [{ nom: 'Ordinateur', px: largeur }, { nom: 'Tablette', px: 768 }, { nom: 'Téléphone', px: 390 }],
            init() {
                this.w = this.$wire;
                this.dernier = null;
                this.bloc = null;
                try { this.ouvert = sessionStorage.getItem('cms-cote') === '1'; } catch (e) {}
                document.body.classList.toggle('cms-cote-ouvert', this.ouvert);
                this.veille = setInterval(() => this.surveiller(), 300);
                this.surRedim = () => this.ajuster();
                window.addEventListener('resize', this.surRedim);
            },
            destroy() {
                clearInterval(this.veille);
                window.removeEventListener('resize', this.surRedim);
                document.body.classList.remove('cms-cote-ouvert');
            },
            panneau() { return document.querySelector('.cms-cote'); },
            basculer() {
                this.ouvert = ! this.ouvert;
                document.body.classList.toggle('cms-cote-ouvert', this.ouvert);
                try { sessionStorage.setItem('cms-cote', this.ouvert ? '1' : '0'); } catch (e) {}
                this.dernier = null;
                this.$nextTick(() => this.ajuster());
            },
            surveiller() {
                if (! this.ouvert) return;
                let valeur;
                try { valeur = JSON.stringify([this.w.get('data'), this.w.get('mountedActions')]); } catch (e) { return; }
                if (valeur === this.dernier) return;
                const premier = this.dernier === null;
                this.dernier = valeur;
                this.etat = 'mise à jour…';
                clearTimeout(this.minuterie);
                this.minuterie = setTimeout(() => this.rafraichir(), premier ? 0 : 400);
            },
            async rafraichir() {
                if (this.enCours) { this.relancer = true; return; }
                this.enCours = true;
                try {
                    const reponse = await borne(this.w.cmsApercuPage());
                    const cadre = this.panneau().querySelector('iframe');
                    const y = cadre.contentWindow ? cadre.contentWindow.scrollY : 0;
                    cadre.onload = () => { this.ajuster(); this.signaler(reponse.bloc, y); };
                    cadre.srcdoc = reponse.html;
                    this.etat = 'à jour';
                } catch (e) {
                    this.etat = 'nouvel essai…';
                    this.dernier = null;
                }
                this.enCours = false;
                if (this.relancer) { this.relancer = false; this.rafraichir(); }
            },
            // Défile jusqu'au bloc en cours de saisie et le signale par un liseré ; sinon garde la position.
            signaler(bloc, y) {
                const cadre = this.panneau().querySelector('iframe');
                const doc = cadre.contentDocument;
                const section = doc && bloc !== null && bloc !== undefined ? doc.querySelector('[data-cms-bloc="' + bloc + '"]') : null;
                if (section) {
                    section.style.outline = '3px solid #f59e0b';
                    section.style.outlineOffset = '-3px';
                    if (bloc !== this.bloc) { section.scrollIntoView({ block: 'start' }); this.bloc = bloc; return; }
                }
                this.bloc = bloc ?? this.bloc;
                cadre.contentWindow && cadre.contentWindow.scrollTo(0, y);
            },
            ajuster() {
                const panneau = this.panneau();
                if (! panneau) return;
                const zone = panneau.querySelector('.cms-cote-zone');
                const cadre = zone.querySelector('iframe');
                const echelle = Math.min(1, zone.clientWidth / this.largeur);
                cadre.style.width = this.largeur + 'px';
                cadre.style.height = (zone.clientHeight / echelle) + 'px';
                cadre.style.transform = 'scale(' + echelle + ')';
            },
        }));
    };

    if (window.Alpine) enregistrer(); else document.addEventListener('alpine:init', enregistrer);
})();
</script>
