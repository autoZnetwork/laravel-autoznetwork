<?php

arch()->preset()->php();

arch()->preset()->security();

arch('everything is final')
    ->expect('Autoznetwork\AutozNetwork\Laravel')
    ->toBeFinal()
    ->ignoring('Autoznetwork\AutozNetwork\Laravel\Tests');
