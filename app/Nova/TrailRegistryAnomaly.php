<?php

namespace App\Nova;

use Wm\WmPackage\TrailRegistry\Nova\TrailRegistryImportAnomaly;

/**
 * Le anomalie di import del Catasto Sentieri (oc:9100), come su Forestas.
 *
 * Estende TrailRegistryImportAnomaly e non la classe base TrailRegistryAnomaly del package:
 * quella è astratta (noticeBody()) e una sottoclasse vuota non si carica. La uriKey resta
 * quella fissa della Resource del package. A dominio spento il trait della classe base la
 * nasconde e ne nega ogni azione.
 */
class TrailRegistryAnomaly extends TrailRegistryImportAnomaly {}
