<?php
return ['default'=>env('IDENTITY_DRIVER','manual'),'drivers'=>['manual'=>[],'nida'=>['base_url'=>env('NIDA_BASE_URL'),'client_id'=>env('NIDA_CLIENT_ID'),'client_secret'=>env('NIDA_CLIENT_SECRET')]]];
