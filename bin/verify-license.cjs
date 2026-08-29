#!/usr/bin/env node
/**
 * bin/verify-license.js — Verificador de licencias JWT de Reina POS.
 *
 * Toma un JWT (string), lo verifica contra storage/public.key y muestra
 * el payload decodificado. Pensado para validar end-to-end que el backend
 * emite tokens compatibles con lo que espera el desktop.
 *
 * Uso:
 *   node bin/verify-license.js "<JWT>"
 *   echo "<JWT>" | node bin/verify-license.js
 *
 * Exit code:
 *   0 = válido
 *   1 = inválido (firma, expiración, formato)
 */

'use strict';

const fs   = require('fs');
const path = require('path');
const jwt  = require('jsonwebtoken');

const PUBLIC_KEY_PATH = path.join(__dirname, '..', 'storage', 'public.key');

function getJwtFromArgs() {
    const arg = process.argv[2];
    if (arg && arg.length > 0) return arg.trim();

    // Permitir pegar el JWT por stdin.
    try {
        const stdin = fs.readFileSync(0, 'utf8');
        return stdin.trim();
    } catch (e) {
        return null;
    }
}

function decodeAndPrint(jwtString, publicKey) {
    const decoded = jwt.verify(jwtString, publicKey, {
        algorithms: ['RS256'],
    });
    const headerB64 = jwtString.split('.')[0];
    const header = JSON.parse(Buffer.from(headerB64, 'base64url').toString('utf8'));

    console.log('');
    console.log('✓ Licencia VÁLIDA');
    console.log('───────────────────────────────');
    console.log('Header   :', JSON.stringify(header));
    console.log('Iss      :', decoded.iss);
    console.log('Iat      :', decoded.iat, '(' + new Date(decoded.iat * 1000).toISOString() + ')');
    console.log('Business :', decoded.businessId);
    console.log('HwId     :', decoded.hwId || '(vacío)');

    if (decoded.exp) {
        const now = Math.floor(Date.now() / 1000);
        const remaining = decoded.exp - now;
        const days = Math.floor(remaining / 86400);
        const hours = Math.floor((remaining % 86400) / 3600);
        console.log('Exp      :', decoded.exp, '(' + new Date(decoded.exp * 1000).toISOString() + ')');
        console.log('          ' + days + ' días, ' + hours + ' horas restantes');
        if (remaining < 0) {
            console.log('� Esta licencia EXPIRÓ hace ' + Math.abs(days) + ' días.');
        }
    } else {
        console.log('Exp      : (no incluido → vitalicia)');
    }
    console.log('───────────────────────────────');
}

function main() {
    if (!fs.existsSync(PUBLIC_KEY_PATH)) {
        console.error('[error] No se encontró storage/public.key.');
        console.error('        Ejecutá ./bin/setup-keys.sh para diagnosticar.');
        process.exit(1);
    }
    const publicKey = fs.readFileSync(PUBLIC_KEY_PATH, 'utf8');
    const jwtString = getJwtFromArgs();

    if (!jwtString) {
        console.error('[uso] node bin/verify-license.js "<JWT>"');
        console.error('       echo "<JWT>" | node bin/verify-license.js');
        process.exit(1);
    }

    try {
        decodeAndPrint(jwtString, publicKey);
        process.exit(0);
    } catch (err) {
        console.error('');
        console.error('✗ Licencia INVÁLIDA: ' + err.message);
        process.exit(1);
    }
}

main();