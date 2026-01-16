<?php
// panel-m2m/includes/helpers.php

/**
 * Este archivo contendrá funciones de ayuda reutilizables.
 */

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * Mapear estado de M2M a estado local
 */
function mapM2MStatus($m2mStatus) {
    $statusMap = [
        'ACTIVATED' => 'activo',
        'DEACTIVATED' => 'inactivo',
        'SUSPENDED' => 'suspendido',
        'BLOCKED' => 'bloqueado',
    ];
    return $statusMap[strtoupper($m2mStatus)] ?? 'inactivo';
}

/**
 * Calcular MB desde bytes
 */
function calculateMB($bytes) {
    return round($bytes / (1024 * 1024), 2);
}

/**
 * Extraer operador del nombre del plan
 */
function extractOperator($planName) {
    if (stripos($planName, 'Movistar') !== false) return 'Movistar';
    if (stripos($planName, 'Entel') !== false) return 'Entel';
    if (stripos($planName, 'Claro') !== false) return 'Claro';
    if (stripos($planName, 'Wom') !== false) return 'Wom';
    return 'Desconocido';
}

/**
 * Calcular límite basado en el plan
 */
function calculateLimit($planName) {
    if (preg_match('/(\d+)\s*GB/i', $planName, $matches)) {
        return intval($matches[1]) * 1024;
    }
    if (preg_match('/(\d+)\s*MB/i', $planName, $matches)) {
        return intval($matches[1]);
    }
    return 1024; // 1GB por defecto
}
