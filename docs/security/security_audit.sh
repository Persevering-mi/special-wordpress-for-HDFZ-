#!/bin/bash
# 综合安全排查脚本
echo '=== 1. /root/.ssh/authorized_keys ==='
cat /root/.ssh/authorized_keys 2>/dev/null
echo
echo '=== 2. /home/*/.ssh/authorized_keys ==='
for h in /home/*; do
  if [ -d "$h/.ssh" ]; then
    echo "--- $h/.ssh/authorized_keys ---"
    cat "$h/.ssh/authorized_keys" 2>/dev/null
  fi
done
echo
echo '=== 3. cron 任务（root 和所有用户）==='
echo '--- root crontab ---'
crontab -l 2>/dev/null
echo '--- /etc/crontab ---'
cat /etc/crontab 2>/dev/null
echo '--- /etc/cron.d/ ---'
ls -la /etc/cron.d/ 2>/dev/null
echo '--- /etc/cron.daily/ ---'
ls -la /etc/cron.daily/ 2>/dev/null
echo '--- /etc/cron.hourly/ ---'
ls -la /etc/cron.hourly/ 2>/dev/null
echo '--- 所有用户 crontab ---'
for u in $(cut -d: -f1 /etc/passwd); do
  crontab -u "$u" -l 2>/dev/null | grep -v '^#' | grep -v '^$' | while read line; do
    echo "$u: $line"
  done
done
echo
echo '=== 4. 系统用户（UID 0 或可登录 shell）==='
echo '--- UID 0 用户（root 权限）---'
awk -F: '$3==0 {print}' /etc/passwd
echo '--- 可登录 shell 用户 ---'
grep -E '/(bash|sh|zsh)$' /etc/passwd
echo '--- 最近添加的用户（UID >= 1000）---'
awk -F: '$3>=1000 {print $1, $3, $6, $7}' /etc/passwd
echo
echo '=== 5. uploads 目录中的 .php 文件 ==='
find /var/www/blog/wp-content/uploads -name '*.php' 2>/dev/null
echo
echo '=== 6. 最近 30 天修改的非主题 PHP 文件（排除已知插件）==='
find /var/www/blog/wp-content -type f -name '*.php' -mtime -30 2>/dev/null | grep -v '/themes/Sakurairo/' | grep -v '/plugins/hdfz-' | grep -v '/mu-plugins/' | head -50
echo
echo '=== 7. /var/www/blog 根目录最近修改的文件 ==='
find /var/www/blog -maxdepth 2 -type f -mtime -30 2>/dev/null | head -30
echo
echo '=== 8. systemd 服务（可疑的服务）==='
systemctl list-unit-files --state=enabled 2>/dev/null | head -30
echo
echo '=== 9. /tmp 和 /var/tmp 中的可疑文件 ==='
ls -la /tmp/ 2>/dev/null | grep -v '^d' | head -20
ls -la /var/tmp/ 2>/dev/null | grep -v '^d' | head -20
echo
echo '=== 10. 检查 wp-config.php 是否被修改 ==='
stat /var/www/blog/wp-config.php
echo '--- 与最新 WordPress 默认 wp-config-sample.php 的差异（如果有的话）---'
diff /var/www/blog/wp-config-sample.php /var/www/blog/wp-config.php 2>/dev/null | head -50
echo
echo '=== 11. Caddy 配置是否被修改 ==='
stat /etc/caddy/Caddyfile
echo
echo '=== 12. 攻击者 IP 在 access log 中的访问 ==='
for ip in 179.43.145.34 195.178.110.103 195.178.110.132; do
  echo "--- 攻击者 IP: $ip ---"
  grep "$ip" /var/log/caddy/*.log 2>/dev/null | wc -l
  echo "（最近 5 条）"
  grep "$ip" /var/log/caddy/*.log 2>/dev/null | tail -5
done
echo
echo '=== 13. 检查 PHP-FPM 配置是否被篡改 ==='
ls -la /etc/php/8.4/fpm/pool.d/ 2>/dev/null
echo
echo '=== 14. 检查 wp-content 目录权限 ==='
ls -la /var/www/blog/wp-content/
echo
echo '=== 15. 检查 hdfz_wall 数据库（另一个数据库，可能被攻击者利用）==='
mysql -uroot -e 'SHOW TABLES FROM hdfz_wall;' 2>/dev/null
echo
echo '=== 16. .htaccess 文件（如果有）==='
find /var/www/blog -name '.htaccess' 2>/dev/null -exec echo '--- {} ---' \; -exec cat {} \;
