<?php

namespace App\Nova;

use Wm\WmPackage\TrailRegistry\Nova\TrailRegistryCode as BaseTrailRegistryCode;

/**
 * Sottoclasse obbligatoria del Catasto Sentieri (oc:9100): wm-package non registra
 * più le Resource del dominio. A dominio spento il trait della classe base la
 * nasconde e ne nega ogni azione.
 */
class TrailRegistryCode extends BaseTrailRegistryCode {}
