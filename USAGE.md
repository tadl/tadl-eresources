# WP EResources user guide

Use a Resource for a database, streaming service, digital collection, or other online resource. Each entry has its own page on your library’s site and a link to the provider.

## Add a resource

1. Open **Resources → Add Resource** in WordPress.
2. Enter the resource name as the title. In the main editor, write a description that tells visitors what they will find and how they can access it. For example, mention if a library card is required or if the service is available only in the library.
3. In the **Resource link** panel, paste the full destination into **Destination URL**. Use the public link you would give a patron, including the library’s sign-in or proxy URL when appropriate.
4. Choose **Set featured image** to upload a logo or select an image from the Media Library. Add appropriate alternative text in the Media Library.
5. Preview the entry, then choose **Publish**. On the published page, **Open resource** takes visitors to the saved destination.

To change a description, image, or destination, open the entry under **Resources**, edit it, and select **Update**. To remove a destination link, clear **Destination URL** and save.

## Show resources together

In the **Resources** list, use **View Resources** to open the public archive. The active theme controls how that archive looks.

With WP Views installed, choose **Views → Add New View**, set **Source** to **WordPress content**, and choose **Resources** under **Content type**. Enable **Featured images** and **Excerpts** for cards with a logo and a short description. Each title links to the library’s resource page. For a curated selection, use **Hand-picked items** and arrange the resources in the order you want visitors to see them. [WP Views user guide](https://github.com/tadl/wp-views/blob/main/USAGE.md)

## Install and update

Download the published WP EResources ZIP from the catalog. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**, select the ZIP, then choose **Install Now** and **Activate Plugin**.

To check for a new version, use **Dashboard → Updates → Check again**. To enable automatic updates, open **Plugins → Installed Plugins** and select **Enable auto-updates** beside WP EResources.
