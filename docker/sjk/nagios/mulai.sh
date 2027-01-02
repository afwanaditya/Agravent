#!/bin/bash
# Menyiapkan konfigurasi Nagios dari folder ini setiap kali container mulai, lalu menjalankan Nagios.
set -euo pipefail

etc=/opt/nagios/etc

cp -Rp /orig/etc/. "$etc/"
rm -f "$etc"/objects/{localhost,printer,switch,windows}.cfg
mkdir -p "$etc/sjk"
cp /konfigurasi/objects/*.cfg "$etc/sjk/"

sed -i \
    -e '\#^cfg_file=.*/localhost.cfg#d' \
    -e '\#^cfg_dir=#d' \
    -e 's#^use_timezone=.*#use_timezone=Asia/Jakarta#' \
    -e 's/^date_format=.*/date_format=iso8601/' \
    -e 's/^check_for_updates=.*/check_for_updates=0/' \
    "$etc/nagios.cfg"
echo "cfg_dir=$etc/sjk" >> "$etc/nagios.cfg"

# Hak akses di cgi.cfg bawaan hanya untuk "nagiosadmin".
sed -i "s/^\(authorized_for_[a-z_]*\)=nagiosadmin/\1=${NAGIOSADMIN_USER}/" "$etc/cgi.cfg"
htpasswd -c -b -B "$etc/htpasswd.users" "$NAGIOSADMIN_USER" "$NAGIOSADMIN_PASS"
chown -R nagios:nagios "$etc"
chmod 640 "$etc/htpasswd.users"

/opt/nagios/bin/nagios -v "$etc/nagios.cfg"

exec /usr/local/bin/start_nagios
