<?php

namespace Appolo\Cms\Boutique;

use RuntimeException;

/** La gestion ne répond pas, refuse le jeton ou n'est pas réglée : le visiteur est invité à réessayer. */
class GestionIndisponible extends RuntimeException {}
