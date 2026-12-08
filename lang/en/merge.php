<?php

return [
    'title' => 'Merge tags and manufacturers',
    'back' => 'Back to settings',
    'intro' => 'Afterwards every pattern of the source belongs to the target; the source is deleted.',
    'tags' => 'Tags',
    'manufacturers' => 'Manufacturers',
    'source' => 'Source (will be deleted)',
    'target' => 'Target (stays)',
    'choose' => '— please choose —',
    'action' => 'Merge',
    'confirm' => '{0} “:source” has no patterns. Merge it into “:target” and delete “:source” anyway?|{1} 1 pattern moves from “:source” to “:target”, then “:source” is deleted. Continue?|[2,*] :count patterns move from “:source” to “:target”, then “:source” is deleted. Continue?',
    'done' => '{0} “:source” was merged into “:target”.|{1} “:source” was merged into “:target”, 1 pattern moved.|[2,*] “:source” was merged into “:target”, :count patterns moved.',
    'tag_hint' => 'If the target lacks a name in one language, it takes the source’s.',
];
