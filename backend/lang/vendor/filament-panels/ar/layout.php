<?php

/*
 * Layout direction is pinned to LTR so the topbar and sidebar never jump
 * sides when the language is toggled — Arabic only flips the strings.
 * Verified: FileLoader::loadNamespaceOverrides merges this on top of
 * vendor/filament/filament/resources/lang/ar/layout.php (array_replace_recursive).
 */

return [
    'direction' => 'ltr',
];
