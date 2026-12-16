<?php

return [

    // The addresses of a load balancer or CDN in front of the site, separated by commas.
    // Leave blank when visitors reach the server directly: trusting everyone ("*") lets
    // them fake their address and get around the limits on codes and sign-ins.
    'proxies' => env('TRUSTED_PROXIES'),

];
