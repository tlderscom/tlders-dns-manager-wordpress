=== TLDers DNS Manager ===
Contributors: tlders
Tags: dns lookup, dns propagation, dns checker, mx record, dns tools
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Requires Plugins: tlders-core
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

DNS record lookups and propagation checks for your visitors, using public DNS-over-HTTPS resolvers.

== Description ==

* **DNS lookup:** A, AAAA, CNAME, MX, NS, TXT, SOA, SRV and CAA, or all at once.
* **Propagation check:** asks Google, Cloudflare, Quad9 and AdGuard at the same time, and shows whether they agree or match the value you expect.
* **Caching and rate limits** per visitor.
* **Shortcodes** `[tlders_dns_lookup]` and `[tlders_dns_propagation]`, plus blocks in TLDers Blocks.

= TLDers Pro =

Everything above is free and complete. The optional TLDers Pro add-on adds:
* an email health check (SPF, DKIM, DMARC) with grades and fixes
* DNSSEC and CAA checks
* DNS change monitoring with email and webhook alerts
* shareable result links and CSV export

= Your data =

Deleting the plugin keeps its settings unless you tick **Delete a TLDers plugin's data when the plugin is deleted** on the TLDers dashboard first.

= External services =

Lookups send the domain name and record type to public DNS-over-HTTPS resolvers: Google Public DNS (https://dns.google, privacy: https://developers.google.com/speed/public-dns/privacy), Cloudflare 1.1.1.1 (https://cloudflare-dns.com, privacy: https://www.cloudflare.com/privacypolicy/), Quad9 (https://quad9.net, privacy: https://quad9.net/privacy/policy/) and AdGuard DNS (https://adguard-dns.io, privacy: https://adguard-dns.io/en/privacy.html). Requests come from your server; the visitor's IP address is not sent.

== Changelog ==

= 0.2.2 =
* Filter and escape output (WordPress.org plugin review).
* Requires TLDers Core 0.4.0.

= 0.2.1 =
* Tested with WordPress 7.1. Code fixes found by Plugin Check.

= 0.2.0 =
* Free vs Pro: Pro feature declarations and hooks for TLDers Pro.
* Requires TLDers Core 0.3.0.

= 0.1.0 =
* First release.
