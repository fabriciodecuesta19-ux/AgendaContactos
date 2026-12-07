<?php

function sanitizarSalida($dato)
{
    if ($dato === null) {
        return null;
    }

    return htmlspecialchars(
        (string) $dato,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}