@once
<style>
    .tdb-grille { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(17rem, 1fr)); }
    .tdb-carte { display: flex; flex-direction: column; gap: .75rem; min-width: 0; }
    .tdb-chiffres { display: flex; flex-wrap: wrap; gap: 1.25rem; align-items: baseline; }
    .tdb-chiffre { font-size: 1.875rem; line-height: 1; font-weight: 600; color: var(--gray-950); }
    .dark .tdb-chiffre { color: #fff; }
    .tdb-chiffre small { display: block; margin-top: .35rem; font-size: .75rem; font-weight: 400; color: var(--gray-500); }
    .tdb-chiffre.alerte { color: var(--danger-600); }
    .tdb-liste { list-style: none; margin: 0; padding: 0; border-top: 1px solid var(--gray-200); }
    .dark .tdb-liste { border-color: rgb(255 255 255 / .1); }
    .tdb-liste li { border-bottom: 1px solid var(--gray-100); }
    .dark .tdb-liste li { border-color: rgb(255 255 255 / .05); }
    .tdb-liste a, .tdb-liste .tdb-ligne { display: flex; gap: .75rem; justify-content: space-between; align-items: baseline; padding: .5rem .25rem; font-size: .875rem; }
    .tdb-liste a:hover { background: var(--gray-50); }
    .dark .tdb-liste a:hover { background: rgb(255 255 255 / .05); }
    .tdb-nom { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; color: var(--gray-950); }
    .dark .tdb-nom { color: #fff; }
    .tdb-nom em { font-style: normal; color: var(--gray-500); }
    .tdb-meta { flex: none; font-size: .75rem; color: var(--gray-500); white-space: nowrap; }
    .tdb-vide { padding: .75rem .25rem; font-size: .875rem; color: var(--gray-500); }
    .tdb-aide { font-size: .8125rem; color: var(--gray-500); margin: 0; }
    .tdb-pied { font-size: .8125rem; }
    .tdb-pied a { color: var(--primary-600); font-weight: 500; }
    .tdb-pied a:hover { text-decoration: underline; }
    .tdb-point + .tdb-point { margin-top: 1.25rem; }
    .tdb-point h4 { display: flex; justify-content: space-between; gap: .5rem; font-size: .875rem; font-weight: 600; margin: 0 0 .25rem; }
    .tdb-ok { color: var(--success-600); }
    .tdb-score { font-weight: 600; }
    .tdb-score.bon { color: var(--success-600); }
    .tdb-score.moyen { color: var(--warning-600); }
    .tdb-score.faible { color: var(--danger-600); }
</style>
@endonce
