<?php
/** The award diagrams of the real renderers, with the existing deterministic WP/data stubs. */
ob_start();
require dirname(__DIR__) . '/ledger-motion-runtime.php';
ob_end_clean();
echo '<main class="aat-container">' . $linked . $linked_arc . '</main>';
