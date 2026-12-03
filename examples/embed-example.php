<?php
// Run with: php examples/embed-example.php
// Shows what the plugin outputs for a post that contains the BBCode.
require __DIR__ . '/../inc/plugins/furystream/embed.php';

echo FuryStreamEmbed::renderBbcode('Watch this: [fs]abcDEF123456[/fs]'), "\n";
