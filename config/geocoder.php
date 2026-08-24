<?php
return ['default'=>env('GEOCODER_DRIVER','nominatim'),'drivers'=>['nominatim'=>['base_url'=>env('NOMINATIM_BASE_URL','https://nominatim.openstreetmap.org')]]];
