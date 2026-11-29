# Recevoir les demandes d'un site APPOLO CMS dans une application

Destination « appli » des formulaires (Configuration › Formulaires et liaisons › Application reliée). Chaque demande
envoyée par un formulaire du site (démo, devis, contact, diagnostic) part en `POST` JSON vers l'adresse réglée, en plus
d'APPOLO Gestion. Elle sert par exemple au suivi des prospects de portail.pro.

## Requête

- `POST` sur l'adresse réglée (https obligatoire), corps JSON, `Content-Type: application/json`.
- `X-Appolo-Timestamp` : heure Unix de l'envoi.
- `X-Appolo-Signature` : `sha256=` + HMAC-SHA256 de `timestamp + "." + corps brut`, avec le secret partagé.
- `X-Appolo-Demande` : identifiant stable de la demande (`domaine/numéro`), le même à chaque renvoi.

```json
{
  "format": "appolo-cms/demande-1",
  "id": "www.portail.pro/128",
  "type": "demo",
  "intitule": "Demande de démo",
  "site": {"nom": "Portail", "url": "https://www.portail.pro"},
  "contact": {"prenom": "Camille", "nom": "Martin", "email": "camille@exemple.fr", "telephone": "05 47 00 00 00",
              "societe": "Union commerciale d'Orthez", "fonction": "Présidente"},
  "message": "…",
  "details": {"Nombre d'adhérents": "45", "Ville": "Orthez"},
  "page": "https://www.portail.pro/demo",
  "origine": "/tarifs",
  "bouton": "Demander une démo · /tarifs",
  "recue_le": "2026-11-30T10:12:00+01:00"
}
```

`type` : `demo`, `devis`, `contact` ou `diagnostic`. `details` : champs propres au formulaire, réglés dans le bloc
Formulaire, par libellé (une case cochée vaut « Oui », une liste à choix multiples est un tableau). Champs vides : `null`.

## Réponse attendue

- `2xx` quand la demande est prise. Un `id` dans la réponse JSON (`{"id": 42}`) est noté sur la demande, côté site.
- Toute autre réponse, ou pas de réponse en 10 s : la demande est marquée en échec et renvoyée par la tâche
  `cms:renvoyer-demandes` (toutes les 15 minutes, 20 essais au plus). Un renvoi garde le même `X-Appolo-Demande` :
  l'appli doit le reconnaître et répondre `2xx` sans créer de doublon.
- Si ni l'appli ni Gestion n'ont pris la demande, le site envoie une copie de secours par e-mail.

## Vérifier la signature (Laravel)

```php
$corps = $request->getContent();
$heure = (string) $request->header('X-Appolo-Timestamp');
$attendue = 'sha256='.hash_hmac('sha256', $heure.'.'.$corps, config('services.appolo_cms.secret'));

abort_unless(ctype_digit($heure) && abs(time() - (int) $heure) <= 300, 401);   // envoi de moins de 5 minutes
abort_unless(hash_equals($attendue, (string) $request->header('X-Appolo-Signature')), 401);

$demande = json_decode($corps, true, flags: JSON_THROW_ON_ERROR);
// … retrouver X-Appolo-Demande déjà reçu ? répondre 200 avec la même référence ; sinon créer la fiche.
return response()->json(['id' => $fiche->id], 201);
```

La route se déclare sans session ni CSRF, avec une limite de débit. Le secret ne se met jamais dans git.
