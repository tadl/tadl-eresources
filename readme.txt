=== TADL EResources ===
Tags: electronic resources, library, digital collections, custom post type
Requires at least: 6.5
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 0.3.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish electronic resources with a description, a destination link, and an image.

== Description ==

Manage databases, streaming services, and digital collections under Resources. Each resource has a public WordPress page and can appear in the resource archive or in a list or grid built with TADL Views.

== Installation ==

Install and activate [TADL Site Versions](https://wordpress.tools.tadl.org/plugins/tadl-site-versions) before installing or updating TADL EResources.

1. Upload the published ZIP through Plugins > Add New Plugin > Upload Plugin.
2. Install and activate TADL EResources.
3. Open Resources > Add Resource, enter the title, description, destination URL and featured image, then publish.

== Changelog ==

= 0.3.5 =
* Warn administrators and skip registration when another plugin or theme already owns the Resources post type or Resource Tags taxonomy.
* Share catalog update checks and verify downloaded ZIPs against the published SHA-256 checksum.

= 0.3.4 =
* Rename the plugin to TADL EResources and package it as `tadl-eresources`.

= 0.3.3 =
* Confirm compatibility with WordPress 7.2.

= 0.3.2 =
* Require TADL Site Versions and WordPress 6.5 or later for native plugin dependency controls.

= 0.3.1 =
* Include the resource title in default provider links and clarify destination and link instructions in both editors.

= 0.3.0 =
* Add Resource Tags so editors can group resources and filter a TADL Views list or grid by tag.

= 0.2.0 =
* Set optional link text for each resource in the block or classic editor. The link text is available to TADL Views and REST clients.

= 0.1.0 =
* Initial release with the Resource content type, destination links and featured images.
