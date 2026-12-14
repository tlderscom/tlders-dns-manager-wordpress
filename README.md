# TLDers DNS Manager

DNS record lookup and propagation checks across public resolvers. Shortcodes: [tlders_dns_lookup] [tlders_dns_propagation]

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress) **0.4.0 or newer**, which must be installed and active first.

**Requirements:** WordPress 6.5+, PHP 8.0+.

## Free and Pro
Everything above is free and complete. [TLDers Pro](https://tlders.com/) adds:
- **Email health:** SPF, DKIM and DMARC with grades and fixes.
- **Security:** DNSSEC and CAA checks.
- **Monitoring:** DNS change alerts by email or webhook.
- **Sharing:** result links and CSV export.

**Hooks** (version 0.2.0):
- `tlders_dns_pre_query` answers a query without contacting a resolver.
- Results carry `ad`, true when the resolver validated the answer with DNSSEC.

## Your data
Deleting the plugin keeps its settings unless **Delete a TLDers plugin's data when the plugin is deleted** is ticked on the TLDers dashboard. See `uninstall.php`.

## Install
Copy this folder to `wp-content/plugins/tlders-dns-manager/` (the folder must be named `tlders-dns-manager`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.

Settings: **wp-admin → TLDers**.
