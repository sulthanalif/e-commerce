#!/usr/bin/env bash
# Salin skill yang terpasang di Claude Code ke .agents/skills/ supaya semua agent
# (Claude Code, Antigravity, Gemini CLI, Codex, dll.) memakai skill yang sama.
#
# Jalankan ulang setiap kali skill di-update di Claude Code, misalnya setelah
# `claude plugin update antislop@anti-slop`, lalu commit hasilnya.
#
#   bash scripts/sync-agent-skills.sh
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DEST="$ROOT/.agents/skills"
USER_SKILLS="$HOME/.claude/skills"
PLUGINS="$HOME/.claude/plugins/cache"

# Skill pribadi di ~/.claude/skills. Skill bawaan akun Claude (folder synced/)
# sengaja tidak ikut: semuanya bergantung pada tool khusus Claude.
PERSONAL=(huashu-design impeccable redesign-skill soft-skill taste-skill ui-ux-pro-max)

# Skill milik repo sendiri, tidak disalin dari mana pun dan tidak boleh dihapus sync.
OWNED=(test-transaksi-ecommerce)

mkdir -p "$DEST"

copy() { # copy <sumber> <nama>
    rsync -a --delete --exclude '__pycache__' --exclude '.DS_Store' --exclude '.git' "$1/" "$DEST/$2/"
    echo "  $2"
}

# Versi plugin terbaru = folder versi yang diurutkan paling akhir.
latest() { ls -d "$1"/*/ 2>/dev/null | sort -V | tail -1; }

echo "Skill pribadi:"
for s in "${PERSONAL[@]}"; do
    if [ -f "$USER_SKILLS/$s/SKILL.md" ]; then copy "$USER_SKILLS/$s" "$s"; else echo "  $s (tidak ada di $USER_SKILLS, dilewati)"; fi
done

for plugin in anti-slop/antislop ponytail/ponytail; do
    dir="$(latest "$PLUGINS/$plugin")"
    if [ -z "$dir" ]; then echo "Plugin $plugin tidak terpasang, dilewati"; continue; fi
    echo "Plugin $plugin ($(basename "$dir")):"
    for s in "$dir"skills/*/; do copy "$s" "$(basename "$s")"; done
done

# Hapus skill yang sudah tidak terpasang lagi di sumbernya.
for d in "$DEST"/*/; do
    name="$(basename "$d")"
    [[ " ${OWNED[*]} " == *" $name "* ]] && continue
    found=0
    [[ " ${PERSONAL[*]} " == *" $name "* ]] && [ -f "$USER_SKILLS/$name/SKILL.md" ] && found=1
    for plugin in anti-slop/antislop ponytail/ponytail; do
        dir="$(latest "$PLUGINS/$plugin")"
        [ -n "$dir" ] && [ -d "$dir/skills/$name" ] && found=1
    done
    if [ $found -eq 0 ]; then rm -rf "$d"; echo "Dihapus (tidak terpasang lagi): $name"; fi
done

echo "Selesai: $(ls "$DEST" | wc -l | tr -d ' ') skill di .agents/skills"
