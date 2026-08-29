#!/usr/bin/env bash
# setup-keys.sh — Reina POS
#
# Valida que storage/private.key y storage/public.key existen,
# tienen formato PEM válido y permisos correctos.
#
# Si falta alguna llave, da instrucciones claras.
#
# Uso:
#   ./bin/setup-keys.sh
#
# Para producción (Railway), las llaves se cargan como variables de entorno:
#   - REINA_LICENSE_PRIVATE_KEY = contenido PEM completo del private.key
#   - REINA_LICENSE_PUBLIC_KEY  = contenido PEM completo del public.key
#
# NO subir storage/private.key al repositorio (ya está en .gitignore).

set -euo pipefail

PRIVATE_KEY="storage/private.key"
PUBLIC_KEY="storage/public.key"

echo "=== Reina POS · Setup Keys ==="
echo ""

ERRORS=0

# Check private.key
echo "→ Verificando storage/private.key..."
if [ ! -f "$PRIVATE_KEY" ]; then
  echo "  ✗ NO ENCONTRADO."
  echo "    Para obtenerlo:"
  echo "    1. cp /home/ramon/projects/ramon/nexa-admin-tool/nexa-admin-tool/private.key storage/private.key"
  echo "    2. O generá un par nuevo con: cd /home/ramon/projects/ramon/nexa-admin-tool/nexa-admin-tool && node setup.js"
  ERRORS=$((ERRORS+1))
else
  # Check permisos
  PERMS=$(stat -c "%a" "$PRIVATE_KEY")
  if [ "$PERMS" != "600" ] && [ "$PERMS" != "400" ]; then
    echo "  ⚠ Permisos: $PERMS (recomendado: 600)"
    echo "    Ejecutar: chmod 600 $PRIVATE_KEY"
  fi

  # Check formato PEM
  if ! grep -q "BEGIN PRIVATE KEY" "$PRIVATE_KEY"; then
    echo "  ✗ El archivo no parece un PEM válido (falta 'BEGIN PRIVATE KEY')."
    ERRORS=$((ERRORS+1))
  else
    SIZE=$(stat -c "%s" "$PRIVATE_KEY")
    echo "  ✓ PEM válido · $PRIVATE_KEY ($SIZE bytes · modo $PERMS)"
  fi
fi
echo ""

# Check public.key
echo "→ Verificando storage/public.key..."
if [ ! -f "$PUBLIC_KEY" ]; then
  echo "  ✗ NO ENCONTRADO."
  echo "    Para obtenerlo: cp /home/ramon/projects/ramon/nexa-admin-tool/nexa-admin-tool/public.key storage/public.key"
  ERRORS=$((ERRORS+1))
else
  PERMS=$(stat -c "%a" "$PUBLIC_KEY")
  if ! grep -q "BEGIN PUBLIC KEY" "$PUBLIC_KEY"; then
    echo "  ✗ El archivo no parece un PEM válido (falta 'BEGIN PUBLIC KEY')."
    ERRORS=$((ERRORS+1))
  else
    SIZE=$(stat -c "%s" "$PUBLIC_KEY")
    echo "  ✓ PEM válido · $PUBLIC_KEY ($SIZE bytes · modo $PERMS)"
  fi
fi
echo ""

# Check env vars para producción
echo "→ Verificando variables de entorno (producción)..."
if [ -z "${REINA_LICENSE_PRIVATE_KEY:-}" ]; then
  echo "  ⚠ REINA_LICENSE_PRIVATE_KEY no está definido en el shell actual."
  echo "    En Railway, agregalo en el servicio api-admin como secret."
  echo "    En local, podés definirlo en .env o usar el archivo storage/private.key."
fi

if [ -z "${REINA_LICENSE_PUBLIC_KEY:-}" ]; then
  echo "  ⚠ REINA_LICENSE_PUBLIC_KEY no está definido en el shell actual."
fi
echo ""

# Verificar que ambas llaves sean par (que el public pueda verificar el private)
if [ -f "$PRIVATE_KEY" ] && [ -f "$PUBLIC_KEY" ]; then
  echo "→ Verificando que las llaves sean un par válido (Node.js)..."
    if command -v node >/dev/null 2>&1; then
    # Verificamos firmando y verificando un token de prueba.
    if [ -d "node_modules/jsonwebtoken" ]; then
      JWT_TEST=$(node -e "
        const jwt = require('jsonwebtoken');
        const fs = require('fs');
        try {
          const priv = fs.readFileSync('$PRIVATE_KEY', 'utf8');
          const pub  = fs.readFileSync('$PUBLIC_KEY',  'utf8');
          const token = jwt.sign({ test: true }, priv, { algorithm: 'RS256' });
          jwt.verify(token, pub, { algorithms: ['RS256'] });
          console.log('OK');
        } catch (e) {
          console.log('FAIL:' + e.message);
          process.exit(1);
        }
      " 2>&1)
      if [ "$JWT_TEST" = "OK" ]; then
        echo "  ✓ Par de llaves válido: firma con private y verifica con public."
      else
        echo "  ✗ Las llaves NO son un par válido ($JWT_TEST)"
        echo "    Regenerá ambas con: cd /home/ramon/projects/ramon/nexa-admin-tool/nexa-admin-tool && rm private.key public.key && node setup.js"
        ERRORS=$((ERRORS+1))
      fi
    else
      echo "  ⚠ bin/node_modules/jsonwebtoken no instalado."
      echo "    Para instalarlo: cp -r /home/ramon/projects/ramon/nexa-admin-tool/nexa-admin-tool/node_modules bin/node_modules"
      echo "    (bin/node_modules está en .gitignore; cada dev lo instala localmente)."
    fi
  else
    echo "  ⚠ Node.js no disponible (skip)."
  fi
fi
echo ""

# Resultado final
if [ "$ERRORS" -eq 0 ]; then
  echo "✓ Todo OK. Backend listo para emitir licencias JWT RS256."
  exit 0
else
  echo "✗ $ERRORS error(es). Revisá los puntos arriba."
  exit 1
fi
