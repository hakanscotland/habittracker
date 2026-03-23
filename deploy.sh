#!/usr/bin/env bash
# =============================================================
#  HabitTracker — Production FTP Deploy Script
#  Usage: bash deploy.sh
# =============================================================

set -euo pipefail

# ── Configuration ────────────────────────────────────────────
FTP_USER="habitftpuser"
FTP_PASSWORD="ESypdDrIbY]=d13f"
FTP_HOST="ftp.adresi.com.tr"
REMOTE_DIR="public_html"          # cPanel root (ayarla gerekirse)
LOCAL_DIR="$(cd "$(dirname "$0")" && pwd)"
DEPLOY_DIR="/tmp/habittracker_deploy"
ARCHIVE="/tmp/habittracker_deploy.tar.gz"

echo ""
echo "═══════════════════════════════════════════"
echo "  🔥 HabitTracker Production Deploy"
echo "═══════════════════════════════════════════"

# ── 1. Build clean deploy package ────────────────────────────
echo ""
echo "📦  [1/4] Deploy paketi hazırlanıyor..."

rm -rf "$DEPLOY_DIR"
mkdir -p "$DEPLOY_DIR"

# Copy project files (exclude dev/local files)
rsync -a --exclude='.git' \
         --exclude='.env' \
         --exclude='.env.production' \
         --exclude='.DS_Store' \
         --exclude='router.php' \
         --exclude='deploy.sh' \
         --exclude='node_modules' \
         "$LOCAL_DIR/" "$DEPLOY_DIR/"

# Use production .env
if [ ! -f "$LOCAL_DIR/.env.production" ]; then
  echo "❌  .env.production bulunamadı! Deploy durduruluyor."
  exit 1
fi
cp "$LOCAL_DIR/.env.production" "$DEPLOY_DIR/.env"

echo "  ✓ Paket hazır: $DEPLOY_DIR"
echo "  ✓ Dosyalar: $(find "$DEPLOY_DIR" -type f | wc -l | tr -d ' ') adet"

# ── 2. Verify .env is set ────────────────────────────────────
echo ""
echo "🔍  [2/4] .env doğrulanıyor..."
echo "  DB_HOST: $(grep DB_HOST "$DEPLOY_DIR/.env" | cut -d= -f2)"
echo "  DB_NAME: $(grep DB_NAME "$DEPLOY_DIR/.env" | cut -d= -f2)"
echo "  DB_USER: $(grep DB_USER "$DEPLOY_DIR/.env" | cut -d= -f2)"
echo "  APP_URL: $(grep APP_URL "$DEPLOY_DIR/.env" | cut -d= -f2)"

# ── 3. Upload via FTP ────────────────────────────────────────
echo ""
echo "🚀  [3/4] FTP'ye yükleniyor → $FTP_HOST/$REMOTE_DIR ..."
echo "    (Bu işlem dosya sayısına göre birkaç dakika sürebilir)"

lftp -c "
set ftp:ssl-force false;
set ftp:ssl-allow yes;
set net:timeout 30;
set net:max-retries 3;
open ftp://$FTP_USER:$FTP_PASSWORD@$FTP_HOST;
mirror --reverse --delete --verbose=1 \
       --exclude='.git/' \
       $DEPLOY_DIR/ $REMOTE_DIR/;
quit
"

echo ""
echo "  ✓ FTP yüklemesi tamamlandı!"

# ── 4. Cleanup ───────────────────────────────────────────────
echo ""
echo "🧹  [4/4] Geçici dosyalar temizleniyor..."
rm -rf "$DEPLOY_DIR" "$ARCHIVE"
echo "  ✓ Temizlendi"

echo ""
echo "═══════════════════════════════════════════"
echo "  ✅ DEPLOY TAMAMLANDI!"
echo "  🌐 Site: https://adresi.com.tr"
echo ""
echo "  ⚠️  İlk kurulumdaysan:"
echo "     → cPanel phpMyAdmin'den database/schema.sql import et"
echo "═══════════════════════════════════════════"
echo ""
