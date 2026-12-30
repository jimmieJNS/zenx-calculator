<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
return [
    'pluginVersion' => 'v1.0.0',
    'pluginName' => 'zenX Calculator',
    'pluginDescription' => 'Product-page quantity calculators for flooring and installation materials: carpet, hard-surface by the box, sheet vinyl, thinset by trowel notch, grout by tile/joint size, and patch/self-leveler by pour thickness. Mode is set per category (Tools > zenX Calculator); the calculator fills the cart quantity. Works with any template and steps aside when the zenX Template already renders one.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'minZcVersion' => '2.0.0',
    'zcVersions' => ['v200','v201','v202','v210','v211','v220','v221','v222','v223'],
    'changelog' => 'v1.0.0 2026-12-30: initial release, packaged from the zenX Template product calculators (modes 1/2/6 flooring, 3 thinset, 4 grout, 5 patch/leveler) as a standalone encapsulated plugin.',
    'pluginGroups' => [],
];
