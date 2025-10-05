✅ Solutions pour la production

  Solution 1 : Utiliser screen ou tmux (Simple)

  # Installer screen si pas disponible
  sudo apt install screen

  # Créer une session screen
  screen -S sms-queue

  # Dans la session screen, lancer la commande
  php artisan queue:work --queue=sms-urgent,sms-high,sms,sms-low --verbose

  # Détacher la session : Ctrl+A puis D
  # Vous pouvez maintenant fermer SSH

  # Pour revenir plus tard à la session :
  screen -r sms-queue

  Solution 2 : Service systemd (Recommandé)

  Créer un service qui démarre automatiquement :

  sudo nano /etc/systemd/system/asnec-sms-queue.service

  [Unit]
  Description=ASNEC SMS Queue Worker
  After=network.target

  [Service]
  Type=simple
  User=www-data
  WorkingDirectory=/path/to/your/ASNEC-STOCK-API
  ExecStart=/usr/bin/php artisan queue:work
  --queue=sms-urgent,sms-high,sms,sms-low --verbose --tries=3
  Restart=always
  RestartSec=3

  [Install]
  WantedBy=multi-user.target

  Puis :
  sudo systemctl enable asnec-sms-queue
  sudo systemctl start asnec-sms-queue
  sudo systemctl status asnec-sms-queue

  Solution 3 : Supervisor (Alternative)

  sudo apt install supervisor

  sudo nano /etc/supervisor/conf.d/asnec-sms-queue.conf

  [program:asnec-sms-queue]
  process_name=%(program_name)s_%(process_num)02d
  command=php artisan queue:work --queue=sms-urgent,sms-high,sms,sms-low
  --verbose --tries=3
  directory=/path/to/your/ASNEC-STOCK-API
  autostart=true
  autorestart=true
  user=www-data
  numprocs=1
  redirect_stderr=true
  stdout_logfile=/var/log/supervisor/asnec-sms-queue.log

  sudo supervisorctl reread
  sudo supervisorctl update
  sudo supervisorctl start asnec-sms-queue

  🎯 Recommandation

  Pour une solution rapide maintenant : Utilisez screen
  Pour la production long terme : Configurez le service systemd


  git add --all :!nul