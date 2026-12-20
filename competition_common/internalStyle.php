<?php
// Inline copy of competition_common/style.css for the pages that embed it (competition/index.php and the show*.php stats pages).
// Since 2026-10-20 (community plan D9) it reads style.css directly, so the two can no longer drift apart;
// before that it was a hand-maintained duplicate of the stylesheet.
print "    <style>\n" . file_get_contents(__DIR__ . '/style.css') . "\n    </style>\n";
