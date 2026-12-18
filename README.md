# christmastreeMAX — a Christmas tree dashboard widget for Zabbix

A dashboard widget for Zabbix that shows a Christmas tree. Every active problem lights up
one bauble in the colour of its severity. While a **Disaster** problem is active, the
initMAX logo on top of the tree lights up like a neon sign.

It is the only Christmas tree where you want as few lights as possible.

<p align="center">
  <img src=".readme/screen/01-incident.webp" width="32%" alt="Tree with every bauble lit, the initMAX logo glowing and a present labelled +2">
  <img src=".readme/screen/02-calm.webp" width="32%" alt="Tree with four lit baubles and the logo switched off">
  <img src=".readme/screen/03-problem-name.webp" width="32%" alt="Problem name shown at the bottom while pointing at a bauble">
</p>

<p align="center"><sub>A busy day with a Disaster · a quiet day · the problem name of the bauble under the pointer.<br>
The pictures are renders of the widget with sample problems.</sub></p>

## What it does

- One lit bauble per active problem, coloured by severity. The colours follow
  *Administration → General → Trigger displaying options*.
- A lit bauble glows on the needles around it and is reflected on the floor. Baubles
  without a problem hang on the tree switched off.
- Pointing at a lit bauble, or reaching it with the Tab key, shows the problem name.
  Clicking it (or pressing Enter) opens the event details.
- The initMAX logo on top is a dark outline when things are calm and lights up in brand
  colours while at least one Disaster problem is active.
- The tree holds 34 baubles. Anything beyond that ends up as a present under the tree,
  labelled `+N`.
- A counter in the top-left corner shows the total number of problems.
- Only problems of monitored hosts and enabled triggers are counted; problems of disabled
  hosts are left out.
- The widget refreshes itself (30 seconds by default), so new problems light up on their own.

## Widget configuration

| Field | Meaning |
| --- | --- |
| Host groups | Limit to these host groups (empty = all) |
| Severity | Limit to these severities (none ticked = all) |
| Show suppressed problems | Also show suppressed problems |
| Animation | Twinkling of the lights (on by default) |

The widget only shows problems the logged-in user is allowed to see.

## Requirements

Zabbix 7.0 or newer.

## Installation

1. Copy this directory into the frontend modules directory as `christmastreeMAX`:

   ```bash
   # package installation (the path depends on your distribution):
   scp -r ./ server:/usr/share/zabbix/ui/modules/christmastreeMAX/

   # official docker compose (volume zabbix-web-modules):
   scp -r ./ server:/var/lib/docker/volumes/<project>_zabbix-web-modules/_data/christmastreeMAX/
   ```

2. Make sure the web server user can read the files (directories `755`, files `644`).
   On RHEL-like systems with SELinux, set the `httpd_sys_content_t` context.

3. In the frontend, as a Super admin, open **Administration → General → Modules**,
   click **Scan directory** and enable the **christmastreeMAX** module.

4. Add a widget of type **christmastreeMAX** to a dashboard.

## Notes

- The module id `christmastreemax` is stored with every placed widget, so do not change it once
  the widget is in use.
- After changing `manifest.json`, run *Scan directory* again. With PHP opcache enabled,
  changes to PHP files may need a PHP-FPM reload.
- The tree is a picture with every bauble switched off (`assets/img/tree.webp`). The view
  draws only what is lit on top of it; the bauble positions are listed in `Widget.php`.
- The lights do not twinkle for users who prefer reduced motion, or when *Animation* is
  switched off in the widget configuration.
- The initMAX logo belongs to initMAX.
