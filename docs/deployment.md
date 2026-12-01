# Deployment and rollback

Installed active version 0.1.2 on isolated Portare staging, https://portare.up.railway.app, Railway project 66d5f189-f54a-4c5e-b07a-3c551d4fa44a / liveedge-web / platform environment production. WordPress itself reports staging. Runtime files live in /var/www/html/wp-content/plugins/portare-product-navigation on the persistent WordPress volume. Five installed hashes match local source; source is backed up on feat/menu-product-navigation in bigberryj/portare-product-navigation.

No production or mainline deployment. No CI/automatic deployment.

Rollback: deactivate only portare-product-navigation through Plugins or guarded WP-CLI. No DB restore, builder restore or changes to other plugins. The plugin creates no content/settings. Private baseline snapshots, candidate archive and the initial installed 0.1.0 archive are under ~/.local/share/portare-backups/product-navigation/ with restrictive permissions. Do not restore the broad content snapshot: concurrent unrelated editorial changes were detected (see evidence).

qa/staging.py deploy is NEW-INSTALL ONLY and refuses an existing directory. For a later update, back up the installed directory, verify target/environment, stage/lint and hash-check explicit changed files, copy only those files, verify all runtime hashes and active version, then repeat browser checks. Preserve unrelated concurrent files and content.
