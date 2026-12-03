<?php

namespace App\Nova;

use Wm\WmPackage\TrailRegistry\Nova\TrailRegistryInconsistency as BaseTrailRegistryInconsistency;

/**
 * Le incongruenze del Catasto Sentieri (oc:9100): il package non registra le Resource del
 * dominio, quindi le registra lo shard con le proprie sottoclassi. A dominio spento il trait
 * della classe base la nasconde e ne nega ogni azione.
 */
class TrailRegistryInconsistency extends BaseTrailRegistryInconsistency {}
