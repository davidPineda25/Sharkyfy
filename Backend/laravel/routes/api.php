<?php

// Every business context keeps its routes in its own file under routes/api.
foreach (glob(__DIR__.'/api/*.php') as $file) {
    require $file;
}
