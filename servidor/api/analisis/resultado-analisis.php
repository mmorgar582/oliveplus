<?php
function sanitize_field($v) {
    return is_string($v) ? trim($v) : $v;
}

function validate_payload(array $data) {
    $required = ['ph','nitrogeno','fosforo','potasio','materia_organica','humedad','textura'];
    foreach ($required as $key) {
        if (!array_key_exists($key, $data) || $data[$key] === '') {
            return [false, "Falta campo: $key"];
        }
    }
    $ph = floatval($data['ph']);
    if ($ph < 0 || $ph > 14) return [false, 'pH fuera de rango'];
    return [true, null];
}

function determine_soil_type(array $d) {
    // normalize
    $ph = floatval($d['ph']);
    $nitrogeno = strtolower($d['nitrogeno']);
    $fosforo = strtolower($d['fosforo']);
    $potasio = strtolower($d['potasio']);
    $materia_organica = strtolower($d['materia_organica']);
    $humedad = strtolower($d['humedad']);
    $textura = strtolower($d['textura']);

    // ARCILLOSO
    if ($humedad === 'humeda' && $textura === 'arcilloso' && ($materia_organica === 'alta' || $materia_organica === 'media') && $ph <= 7.5) {
        return 'arcilloso';
    }

    // ARENOSO
    if ($humedad === 'seca' && $textura === 'arenoso' && $materia_organica === 'baja' && $nitrogeno === 'bajo') {
        return 'arenoso';
    }

    // CALIZO
    if ($ph >= 7.5 && ($fosforo === 'bajo' || $fosforo === 'medio') && ($textura === 'franco' || $textura === 'arcilloso')) {
        return 'calizo';
    }

    return 'indeterminado';
}
