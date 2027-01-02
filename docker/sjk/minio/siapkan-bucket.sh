#!/bin/sh
# Dijalankan sekali oleh service storage-init; aman diulang.
set -eu

mc alias set sjk http://storage:9000 "$MINIO_ROOT_USER" "$MINIO_ROOT_PASSWORD" >/dev/null

mc mb --ignore-existing "sjk/$BUCKET_PUBLIC" "sjk/$BUCKET_PRIVATE"
# Publik: isi berkas bisa dibuka siapa saja, tetapi daftar isinya tidak.
cat > /tmp/publik.json <<JSON
{"Version":"2012-10-17","Statement":[{"Effect":"Allow","Principal":{"AWS":["*"]},"Action":["s3:GetObject"],"Resource":["arn:aws:s3:::$BUCKET_PUBLIC/*"]}]}
JSON
mc anonymous set-json /tmp/publik.json "sjk/$BUCKET_PUBLIC"
mc anonymous set none "sjk/$BUCKET_PRIVATE"

# Akun untuk Laravel, hanya berhak atas dua bucket ini.
cat > /tmp/aplikasi.json <<JSON
{"Version":"2012-10-17","Statement":[{"Effect":"Allow","Action":["s3:*"],"Resource":["arn:aws:s3:::$BUCKET_PUBLIC","arn:aws:s3:::$BUCKET_PUBLIC/*","arn:aws:s3:::$BUCKET_PRIVATE","arn:aws:s3:::$BUCKET_PRIVATE/*"]}]}
JSON
mc admin user add sjk "$APP_S3_KEY" "$APP_S3_SECRET" >/dev/null
mc admin policy create sjk agravent-aplikasi /tmp/aplikasi.json
mc admin policy attach sjk agravent-aplikasi --user "$APP_S3_KEY" || \
    mc admin user info sjk "$APP_S3_KEY" | grep -q agravent-aplikasi

echo "Bucket $BUCKET_PUBLIC (publik) dan $BUCKET_PRIVATE (privat) siap."
