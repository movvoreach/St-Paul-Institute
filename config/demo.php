<?php

return [
    'auto_fill_enabled' => filter_var(env('AUTO_FILL_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
];
