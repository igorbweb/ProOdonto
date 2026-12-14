<?php
test( 'sanitize_title remove acento', fn() => assert_same( 'o-que-voce-sente', sanitize_title( 'O que você sente' ) ) );
