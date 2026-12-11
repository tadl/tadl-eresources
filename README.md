# TADL EResources

TADL EResources adds **Resources** to the WordPress dashboard for managing library databases, digital collections, and other electronic resources. Each entry has a local page with a description and a link to the provider. Editors can set descriptive link text or let the plugin use the resource title. [User guide](https://github.com/tadl/tadl-eresources/blob/main/USAGE.md) · [Features](https://github.com/tadl/tadl-eresources/blob/main/FEATURES.md)

## Content model

EResources needs both the `resource` post type and `resource_tag` taxonomy. If either is already in use at registration time, WordPress displays a conflict notice to administrators. Resolve the naming conflict before using EResources.

| Resource field | WordPress storage |
| --- | --- |
| Title | Native post title on the public `resource` post type |
| Description | Post content, editable in the WordPress editor |
| Destination URL | Single `resource_url` string registered for this post type |
| Link text | Optional plain-text caption stored in `resource_link_text` |
| Image | Featured image attachment in the Media Library |
| Resource Tags | Terms in the `resource_tag` taxonomy |

The REST collection is `/wp-json/wp/v2/resources`. REST clients use `title`, `content`, `meta.resource_url`, `meta.resource_link_text`, `featured_media`, and `resource-tags` (term IDs). The term collection is `/wp-json/wp/v2/resource-tags`. The WordPress permalink identifies the library’s resource page. The provider’s destination lives in `meta.resource_url`.

## Development

Use `tadl-wordpress.json` to build the installable ZIP. After installing and activating it on a disposable WordPress test site, run the integration check from this checkout.

```sh
php tests/resources.php /path/to/wordpress/wp-load.php
```

Keep the plugin header and stable tag in sync when issuing a release. The repository supplies the catalog artwork, usage guide, features, and update client. [Packaging and testing conventions](https://github.com/tadl/TADLWordpress/blob/main/AGENTS.md)
