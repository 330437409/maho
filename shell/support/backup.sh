#!/bin/bash
#
# SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
# SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
# SPDX-License-Identifier: OSL-3.0
#
# Support module backup helper. Creates code and database archives in the
# configured output directory. Invoked by Enterprise_Support_Model_Backup.

set -u

NAME=""
MODE=""
OUTPUT_PATH=""

while [ $# -gt 0 ]; do
    case "$1" in
        --name=*)
            NAME="${1#*=}"
            shift
            ;;
        --name)
            NAME="${2:-}"
            shift 2
            ;;
        --mode=*)
            MODE="${1#*=}"
            shift
            ;;
        --mode)
            MODE="${2:-}"
            shift 2
            ;;
        --outputpath=*)
            OUTPUT_PATH="${1#*=}"
            shift
            ;;
        --outputpath)
            OUTPUT_PATH="${2:-}"
            shift 2
            ;;
        *)
            shift
            ;;
    esac
done

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BASE_DIR="$(cd "$SCRIPT_DIR/../.." && pwd)"
CONFIG_FILE="$BASE_DIR/app/etc/local.xml"

if [ -z "$OUTPUT_PATH" ]; then
    OUTPUT_PATH="$BASE_DIR/var/support/"
fi
case "$OUTPUT_PATH" in
    */) ;;
    *) OUTPUT_PATH="${OUTPUT_PATH}/" ;;
esac

fail() {
    echo "ERROR: $*"
    exit 1
}

if [ "$MODE" = "check" ]; then
    for required_command in php tar gzip; do
        if ! command -v "$required_command" >/dev/null 2>&1; then
            fail "Required command not found: $required_command"
        fi
    done
    if [ ! -r "$CONFIG_FILE" ]; then
        fail "Cannot read configuration file: $CONFIG_FILE"
    fi
    php "$SCRIPT_DIR/backup_db.php" --check "$BASE_DIR" "$CONFIG_FILE" || exit 1
    exit 0
fi

if [ -z "$NAME" ]; then
    fail "Backup name is required"
fi
if ! mkdir -p "$OUTPUT_PATH" 2>/dev/null || [ ! -w "$OUTPUT_PATH" ]; then
    fail "Output directory is not writable: $OUTPUT_PATH"
fi

case "$MODE" in
    code)
        TARGET="${OUTPUT_PATH}${NAME}.tar.gz"
        TEMP_TARGET="${OUTPUT_PATH}${NAME}.tmp.tar.gz"
        rm -f "$TEMP_TARGET"
        echo "Creating code backup: $TARGET"
        if ! tar -czf "$TEMP_TARGET" \
            -C "$BASE_DIR" \
            --exclude='./var' \
            --exclude='./node_modules' \
            --exclude='./.git' \
            --exclude='./.tmp' \
            --exclude='./.php-cs-fixer.cache' \
            --exclude='./.php-cs-fixer.phtml.cache' \
            --exclude='./.phpstan.cache' \
            .; then
            rm -f "$TEMP_TARGET"
            fail "Code backup failed"
        fi
        if ! mv "$TEMP_TARGET" "$TARGET"; then
            rm -f "$TEMP_TARGET"
            fail "Unable to finalize code backup: $TARGET"
        fi
        echo "Code backup completed: $TARGET"
        ;;
    db)
        TARGET="${OUTPUT_PATH}${NAME}.sql.gz"
        TEMP_TARGET="${OUTPUT_PATH}${NAME}.tmp.sql.gz"
        rm -f "$TEMP_TARGET"
        echo "Creating database backup: $TARGET"
        if ! php "$SCRIPT_DIR/backup_db.php" "$BASE_DIR" "$CONFIG_FILE" "$TEMP_TARGET"; then
            rm -f "$TEMP_TARGET"
            fail "Database backup failed"
        fi
        if ! mv "$TEMP_TARGET" "$TARGET"; then
            rm -f "$TEMP_TARGET"
            fail "Unable to finalize database backup: $TARGET"
        fi
        echo "Database backup completed: $TARGET"
        ;;
    *)
        fail "Unsupported backup mode: ${MODE:-<empty>}"
        ;;
esac
